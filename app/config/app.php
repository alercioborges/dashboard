<?php

/**
 * Resolve a URL pública e o diretório base da aplicação.
 *
 * Preferência: APP_URL fixa no .env. O header Host é controlado pelo cliente,
 * então só é usado como fallback em desenvolvimento.
 */
$pathUrl = (function (): array {

    $env = $_ENV['APP_MODE_ENV'] ?? 'production';
    $appUrl = trim((string) ($_ENV['APP_URL'] ?? ''));

    if ($appUrl !== '') {
        $parts = parse_url($appUrl);

        if (
            $parts === false
            || !in_array($parts['scheme'] ?? '', ['http', 'https'], true)
            || empty($parts['host'])
        ) {
            throw new RuntimeException('APP_URL inválida. Use algo como https://exemplo.com ou https://exemplo.com/dashboard');
        }

        $baseDir = rtrim($parts['path'] ?? '', '/');

        return [
            'url'     => rtrim($appUrl, '/'),
            'baseDir' => $baseDir,
        ];
    }

    // Em produção, não aceitar a URL vinda da requisição
    if ($env === 'production') {
        throw new RuntimeException('APP_URL não definida. Configure-a no .env em produção.');
    }

    // ---- Fallback apenas para desenvolvimento ----
    $isHttps = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] === 'on')
        || (isset($_SERVER['SERVER_PORT']) && $_SERVER['SERVER_PORT'] == 443);

    $protocol = $isHttps ? 'https://' : 'http://';
    $host     = $_SERVER['HTTP_HOST'] ?? 'localhost';

    $baseDir = trim(dirname($_SERVER['SCRIPT_NAME'] ?? ''), '/');
    if (substr($baseDir, -6) === 'public') {
        $baseDir = rtrim(substr($baseDir, 0, -6), '/');
    }
    $baseDir = $baseDir ? '/' . $baseDir : '';

    return [
        'url'     => $protocol . $host . $baseDir,
        'baseDir' => $baseDir,
    ];
})();

return [
    'debug'           => filter_var($_ENV['APP_DEBUG'] ?? false, FILTER_VALIDATE_BOOLEAN),
    'env'             => $_ENV['APP_MODE_ENV'] ?? 'production',
    'baseDir'         => $pathUrl['baseDir'],
    'url'             => $pathUrl['url'],
    'trusted_proxies' => array_values(array_filter(array_map('trim', explode(',', (string) ($_ENV['TRUSTED_PROXIES'] ?? '')) ))),
];