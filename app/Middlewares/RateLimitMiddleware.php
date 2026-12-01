<?php

namespace App\Middlewares;

use App\Services\RateLimiterService;
use App\Support\ClientIp;
use Psr\Http\Message\ResponseInterface;
use Psr\Http\Message\ServerRequestInterface;
use Psr\Http\Server\MiddlewareInterface;
use Psr\Http\Server\RequestHandlerInterface;

class RateLimitMiddleware implements MiddlewareInterface
{
    /**
     * @param int      $maxAttempts    Tentativas por IP + e-mail na janela (bloqueio duro)
     * @param int      $decayMinutes   Tamanho da janela, em minutos
     * @param ?int     $maxPerIp       Tentativas por IP, todas as contas (padrão: 4x $maxAttempts)
     * @param int      $emailSoftLimit A partir de quantas tentativas na conta (de qualquer IP)
     *                                 passa a atrasar a resposta. 0 = desativado
     */
    public function __construct(
        private RateLimiterService $rateLimiter,
        private string $action,
        private int $maxAttempts,
        private int $decayMinutes,
        private array $trustedProxies = [],
        private ?int $maxPerIp = null,
        private int $emailSoftLimit = 0
    ) {}

    public function process(ServerRequestInterface $request, RequestHandlerInterface $handler): ResponseInterface
    {
        $ip = ClientIp::bucket(ClientIp::resolve($request, $this->trustedProxies));

        $emailHash = $this->emailHash($request);

        // Limites duros: chave => máximo
        $limits = ["ip:{$ip}" => $this->maxPerIp ?? $this->maxAttempts * 4];

        $ipEmailKey = null;
        if ($emailHash !== null) {
            $ipEmailKey = "ipemail:{$ip}:{$emailHash}";
            $limits[$ipEmailKey] = $this->maxAttempts;
        }

        foreach ($limits as $key => $max) {
            if ($this->rateLimiter->tooManyAttempts($key, $this->action, $max, $this->decayMinutes)) {

                $seconds = $this->rateLimiter->availableIn($key, $this->action, $this->decayMinutes);
                $minutes = max(1, (int) ceil($seconds / 60));

                flash('error', error("Muitas tentativas. Tente novamente em {$minutes} minuto(s)."));

                return redirect(getRequestPath($request));
            }
        }

        // Registra ANTES de processar: provocar erro 500 repetido não burla o limite
        foreach (array_keys($limits) as $key) {
            $this->rateLimiter->hit($key, $this->action);
        }

        // Limite suave por conta: atrasa em vez de bloquear (não permite trancar a conta de outra pessoa)
        $emailKey = null;
        if ($emailHash !== null && $this->emailSoftLimit > 0) {
            $emailKey = "email:{$emailHash}";

            $count = $this->rateLimiter->attempts($emailKey, $this->action, $this->decayMinutes);

            if ($count >= $this->emailSoftLimit) {
                // 200 ms por tentativa acima do limite, no máximo 2 s
                usleep(min($count - $this->emailSoftLimit + 1, 10) * 200_000);
            }

            $this->rateLimiter->hit($emailKey, $this->action);
        }

        // O controller usa isto para zerar SÓ o que é da conta, depois de um login bem-sucedido.
        // A chave por IP nunca é zerada: senão quem tem uma conta própria reiniciaria o limite.
        $resetKeys = array_values(array_filter([$ipEmailKey, $emailKey]));

        $request = $request->withAttribute('rate_limit.reset', [
            'action' => $this->action,
            'keys'   => $resetKeys,
        ]);

        return $handler->handle($request);
    }

    /**
     * Hash do e-mail normalizado (tamanho fixo, não guarda o e-mail em texto).
     * Valores que não são string (ex.: email[]=x) são ignorados.
     */
    private function emailHash(ServerRequestInterface $request): ?string
    {
        $body = $request->getParsedBody();

        if (!is_array($body) || !isset($body['email']) || !is_string($body['email'])) {
            return null;
        }

        $email = mb_strtolower(trim(mb_substr($body['email'], 0, 254)));

        return $email === '' ? null : hash('sha256', $email);
    }
}
