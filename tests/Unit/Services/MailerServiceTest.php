<?php

namespace Tests\Unit\Services;

use PHPUnit\Framework\TestCase;

final class MailerServiceTest extends TestCase
{
    public function testAuthenticationFlagParsesFalseStrings(): void
    {
        $base = [
            'MAIL_HOST' => 'smtp.exemplo.com',
            'MAIL_PORT' => '587',
            'MAIL_FROM_ADDRESS' => 'no-reply@exemplo.com',
            'MAIL_USERNAME' => 'u',
            'MAIL_PASSWORD' => 'p',
        ];

        foreach (['false' => false, 'no' => false, '0' => false, 'true' => true, '1' => true] as $raw => $expected) {
            $_ENV = $base + ['MAIL_AUTHENTICATION' => (string) $raw];

            $config = require __DIR__ . '/../../../app/config/smtp.php';

            $this->assertSame($expected, $config['auth'], "MAIL_AUTHENTICATION={$raw}");
        }
    }
}
