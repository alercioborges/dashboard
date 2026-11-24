<?php

namespace App\Middlewares;

use Psr\Http\Message\ResponseInterface;
use Psr\Http\Message\ServerRequestInterface;
use Psr\Http\Server\MiddlewareInterface;
use Psr\Http\Server\RequestHandlerInterface;
use Slim\Psr7\Response;

class TrustedHostMiddleware implements MiddlewareInterface
{
    private string $allowedHost;

    public function __construct(string $appUrl)
    {
        $parts = parse_url($appUrl);
        $host  = strtolower($parts['host'] ?? '');
        $port  = $parts['port'] ?? null;

        $this->allowedHost = $port ? "{$host}:{$port}" : $host;
    }

    public function process(ServerRequestInterface $request, RequestHandlerInterface $handler): ResponseInterface
    {
        $uri  = $request->getUri();
        $host = strtolower($uri->getHost() . ($uri->getPort() ? ':' . $uri->getPort() : ''));

        // Comparação sem a porta padrão, para não bloquear :80/:443 implícitas
        $normalize = fn(string $h): string => preg_replace('/:(80|443)$/', '', $h);

        if ($normalize($host) !== $normalize($this->allowedHost)) {
            $response = new Response(400);
            $response->getBody()->write('Invalid host');
            return $response;
        }

        return $handler->handle($request);
    }
}
