<?php

namespace App\Interfaces;

interface AuthVersionStoreInterface
{
    /** Versão atual da chave (0 se nunca houve alteração). */
    public function get(string $key): int;

    /** Marca a chave como alterada agora. */
    public function bump(string $key): void;
}