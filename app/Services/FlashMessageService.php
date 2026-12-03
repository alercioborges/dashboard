<?php

namespace App\Services;

class FlashMessageService
{
    public static function add(string $index, string $type, string $message): array
    {
        return $_SESSION['flash'][$index] = [
            'type'    => $type,
            'message' => $message,
        ];
    }

    public static function get(string $field): ?array
    {
        if (isset($_SESSION['flash'][$field])) {
            $flash = $_SESSION['flash'][$field];
            unset($_SESSION['flash'][$field]);
            return $flash;
        }

        return null;
    }

    public static function render(array $flash): string
    {
        $message = htmlspecialchars(
            (string) ($flash['message'] ?? ''),
            ENT_QUOTES | ENT_SUBSTITUTE,
            'UTF-8'
        );

        if (($flash['type'] ?? '') === 'success') {
            return '<div class="alert alert-success alert-dismissible fade show" role="alert"><strong>' . $message . '</strong><button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button></div>';
        }

        return '<div class="alert alert-danger" role="alert"><strong>' . $message . '</strong></div>';
    }
}
