<?php

namespace App\Services;

use App\Interfaces\AuthVersionStoreInterface;

final class FileAuthVersionStore implements AuthVersionStoreInterface
{
    public function __construct(private string $dir)
    {
        if (!is_dir($dir) && !@mkdir($dir, 0775, true) && !is_dir($dir)) {
            throw new \RuntimeException("Não foi possível criar o diretório: {$dir}");
        }
    }

    public function get(string $key): int
    {
        $raw = @file_get_contents($this->path($key));

        return $raw === false ? 0 : (int) $raw;
    }

    public function bump(string $key): void
    {
        $path = $this->path($key);
        $tmp  = $path . '.' . bin2hex(random_bytes(4)) . '.tmp';

        // Valor = microssegundos atuais: sempre maior que o anterior e sem
        // condição de corrida de "ler e incrementar".
        file_put_contents($tmp, (string) (int) (microtime(true) * 1_000_000), LOCK_EX);
        rename($tmp, $path); // troca atômica
    }

    private function path(string $key): string
    {
        return $this->dir . '/' . preg_replace('/[^a-z0-9_]/i', '_', $key) . '.ver';
    }
}
