<?php

namespace Tests\Unit;

use App\Worker\JobContract;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

class JobContractTest extends TestCase
{
    private static function examples(string $kind): array
    {
        $files = glob(__DIR__.'/../../../contracts/examples/'.$kind.'/*.json');
        self::assertNotEmpty($files);

        return array_combine(array_map('basename', $files), array_map(fn ($f) => [$f], $files));
    }

    public static function valid(): array
    {
        return self::examples('valid');
    }

    public static function invalid(): array
    {
        return self::examples('invalid');
    }

    #[DataProvider('valid')]
    public function test_valid_examples_pass(string $file): void
    {
        $this->assertSame([], JobContract::errors(file_get_contents($file)));
    }

    #[DataProvider('invalid')]
    public function test_invalid_examples_are_rejected(string $file): void
    {
        $this->assertNotSame([], JobContract::errors(file_get_contents($file)));
    }
}
