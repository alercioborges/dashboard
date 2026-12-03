<?php

use PHPMailer\PHPMailer\PHPMailer;

/** Lê uma variável obrigatória do .env, com mensagem clara se faltar. */
$required = static function (string $key): string {
    $value = $_ENV[$key] ?? '';

    if (!is_string($value) || trim($value) === '') {
        throw new RuntimeException("Variável de ambiente obrigatória ausente: {$key}");
    }

    return trim($value);
};

// "true", "1", "yes", "on" => true. "false", "0", "no", "off", vazio ou ausente => false.
$auth = filter_var($_ENV['MAIL_AUTHENTICATION'] ?? false, FILTER_VALIDATE_BOOLEAN);

$port = filter_var($required('MAIL_PORT'), FILTER_VALIDATE_INT, [
    'options' => ['min_range' => 1, 'max_range' => 65535],
]);

if ($port === false) {
    throw new RuntimeException('MAIL_PORT inválida: use um número entre 1 e 65535.');
}

$fromEmail = $required('MAIL_FROM_ADDRESS');

if (filter_var($fromEmail, FILTER_VALIDATE_EMAIL) === false) {
    throw new RuntimeException('MAIL_FROM_ADDRESS não é um e-mail válido.');
}

return [
    'host'       => $required('MAIL_HOST'),
    'port'       => $port,
    'auth'       => $auth,
    // Usuário e senha só são exigidos quando a autenticação está ligada
    'username'   => $auth ? $required('MAIL_USERNAME') : (string) ($_ENV['MAIL_USERNAME'] ?? ''),
    'password'   => $auth ? $required('MAIL_PASSWORD') : (string) ($_ENV['MAIL_PASSWORD'] ?? ''),
    'encryption' => match (strtolower(trim((string) ($_ENV['MAIL_ENCRYPTION'] ?? 'tls')))) {
        'ssl', 'smtps' => PHPMailer::ENCRYPTION_SMTPS,
        'none'         => '',   // sem criptografia: só para relay local/desenvolvimento
        default        => PHPMailer::ENCRYPTION_STARTTLS,
    },
    'from_email' => $fromEmail,
    'from_name'  => (string) ($_ENV['MAIL_FROM_NAME'] ?? ''),
];
