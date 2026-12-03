<?php

function dd($data): void
{
    echo "<pre>";
    print_r($data);
    echo "</pre>";
    die();
}

function path(): string
{
    $vendorDir = dirname(dirname(__FILE__));
    return dirname($vendorDir);
}

function flash(string $index, array $flash): array
{
    return \App\Services\FlashMessageService::add($index, $flash['type'], $flash['message']);
}

function error(string $message): array
{
    return ['type' => 'error', 'message' => $message];
}

function success(string $message): array
{
    return ['type' => 'success', 'message' => $message];
}

function getUrl(): string
{
    return $GLOBALS['app_config']['url'];
}

function getDir(): string
{
    return $GLOBALS['app_config']['baseDir'];
}

function redirect(string $target, int $status = 302): Slim\Psr7\Response
{
    return \App\Services\RedirectService::redirect($target, $status);
}

function back(): void
{
    \App\Services\RedirectService::back();
    exit;
}

function loader(string $file): mixed
{
    return \App\Services\LoadFileService::file($file);
}

function getRequestPath(Psr\Http\Message\ServerRequestInterface $request): string
{
    return \App\Services\RedirectService::getRequestPath($request);
}
