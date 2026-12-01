<?php

namespace App\Support;

use Psr\Http\Message\ServerRequestInterface;

final class ClientIp
{
    /**
     * IP real do cliente.
     *
     * X-Forwarded-For só é lido se a conexão vier de um proxy confiável. A lista é
     * percorrida da DIREITA para a ESQUERDA: cada proxy confiável acrescenta o IP
     * de quem falou com ele, então o primeiro IP não confiável (visto da direita) é
     * o cliente. Tudo à esquerda disso pode ter sido forjado pelo cliente.
     */
    public static function resolve(ServerRequestInterface $request, array $trustedProxies = []): string
    {
        $remote = (string) ($request->getServerParams()['REMOTE_ADDR'] ?? '');

        if (filter_var($remote, FILTER_VALIDATE_IP) === false) {
            return '0.0.0.0';
        }

        if (!self::isTrusted($remote, $trustedProxies)) {
            return $remote;
        }

        $header = $request->getHeaderLine('X-Forwarded-For');

        if ($header === '') {
            return $remote;
        }

        $chain = array_map('trim', explode(',', $header));

        for ($i = count($chain) - 1; $i >= 0; $i--) {
            $ip = $chain[$i];

            // Cabeçalho malformado: não confia em nada dele
            if (filter_var($ip, FILTER_VALIDATE_IP) === false) {
                return $remote;
            }

            if (!self::isTrusted($ip, $trustedProxies)) {
                return $ip;
            }
        }

        return $remote;
    }

    /**
     * Valor para usar na chave do rate limit. IPv6 é agrupado em /64, porque um
     * único cliente costuma receber um bloco inteiro e trocaria de endereço
     * a cada tentativa.
     */
    public static function bucket(string $ip): string
    {
        $bin = self::pack($ip);

        if ($bin !== null && strlen($bin) === 16) {
            return bin2hex(substr($bin, 0, 8)) . '::/64';
        }

        return $ip;
    }

    private static function isTrusted(string $ip, array $trusted): bool
    {
        foreach ($trusted as $entry) {
            if (self::matches($ip, (string) $entry)) {
                return true;
            }
        }

        return false;
    }

    private static function matches(string $ip, string $entry): bool
    {
        $ipBin = self::pack($ip);

        if ($ipBin === null) {
            return false;
        }

        if (!str_contains($entry, '/')) {
            return $ipBin === self::pack($entry);
        }

        [$subnet, $bits] = explode('/', $entry, 2);
        $subBin = self::pack($subnet);

        if (
            $subBin === null
            || !ctype_digit($bits)
            || strlen($subBin) !== strlen($ipBin)
            || (int) $bits > strlen($ipBin) * 8
        ) {
            return false;
        }

        $bits  = (int) $bits;
        $bytes = intdiv($bits, 8);
        $rest  = $bits % 8;

        if ($bytes > 0 && substr($ipBin, 0, $bytes) !== substr($subBin, 0, $bytes)) {
            return false;
        }

        if ($rest === 0) {
            return true;
        }

        $mask = (0xFF << (8 - $rest)) & 0xFF;

        return (ord($ipBin[$bytes]) & $mask) === (ord($subBin[$bytes]) & $mask);
    }

    /** Binário do IP; IPv4 mapeado em IPv6 (::ffff:a.b.c.d) vira IPv4 puro. */
    private static function pack(string $ip): ?string
    {
        $bin = @inet_pton($ip);

        if ($bin === false) {
            return null;
        }

        if (strlen($bin) === 16 && str_starts_with($bin, "\0\0\0\0\0\0\0\0\0\0\xff\xff")) {
            return substr($bin, 12);
        }

        return $bin;
    }
}