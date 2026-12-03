<?php

namespace Tests\Unit\Services;

use App\Services\FlashMessageService;
use PHPUnit\Framework\TestCase;

class FlashMessageServiceTest extends TestCase
{
    protected function setUp(): void
    {
        $_SESSION = [];
    }

    protected function tearDown(): void
    {
        $_SESSION = [];
    }

    public function testAddStoresTypeAndMessageUnderFlashKey(): void
    {
        FlashMessageService::add('email', 'error', 'E-mail inválido');

        $this->assertSame(
            ['type' => 'error', 'message' => 'E-mail inválido'],
            $_SESSION['flash']['email']
        );
        $this->assertArrayNotHasKey('email', $_SESSION);
    }

    public function testGetReturnsAndRemovesFlash(): void
    {
        FlashMessageService::add('message', 'success', 'Feito');

        $this->assertSame(
            ['type' => 'success', 'message' => 'Feito'],
            FlashMessageService::get('message')
        );
        $this->assertNull(FlashMessageService::get('message'));
    }

    public function testRenderEscapesMessageAndUsesErrorClass(): void
    {
        $html = FlashMessageService::render([
            'type'    => 'error',
            'message' => "<script>alert('x')</script>",
        ]);

        $this->assertStringContainsString('alert-danger', $html);
        $this->assertStringNotContainsString('<script>', $html);
        $this->assertStringContainsString('&lt;script&gt;', $html);
    }

    public function testRenderSuccessIsDismissible(): void
    {
        $html = FlashMessageService::render(['type' => 'success', 'message' => 'Ok']);

        $this->assertStringContainsString('alert-success', $html);
        $this->assertStringContainsString('btn-close', $html);
    }
}
