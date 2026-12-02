<?php

namespace Tests\Unit\Services\Validators;

use App\Services\Validators\Sanitize;
use PHPUnit\Framework\TestCase;

class SanitizeTest extends TestCase
{
    private function sanitizer(): Sanitize
    {
        return new class extends Sanitize {
            public function run(array $data): array
            {
                return $this->sanitize($data);
            }
        };
    }

    public function testDoesNotHtmlEncodeValuesBeforeStorage(): void
    {
        $result = $this->sanitizer()->run([
            'firstname'   => " O'Brien ",
            'email'       => 'ana&bia@example.com',
            'description' => 'Perfil <b>especial</b> & útil',
        ]);

        $this->assertSame("O'Brien", $result['firstname']);
        $this->assertSame('ana&bia@example.com', $result['email']);
        $this->assertSame('Perfil <b>especial</b> & útil', $result['description']);
    }

    public function testKeepsPasswordsUntouched(): void
    {
        $result = $this->sanitizer()->run(['password' => ' senha&123 ']);

        $this->assertSame(' senha&123 ', $result['password']);
    }

    public function testStripsControlCharactersAndSanitizesNestedValues(): void
    {
        $result = $this->sanitizer()->run([
            'name' => "Ana\x00\x1F Silva",
            'tags' => ['  um&dois  '],
        ]);

        $this->assertSame('Ana Silva', $result['name']);
        $this->assertSame('um&dois', $result['tags'][0]);
    }
}
