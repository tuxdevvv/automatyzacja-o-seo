<?php

namespace Tests\Unit;

use App\Worker\Contracts;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

class ContractsTest extends TestCase
{
    private static function examples(string $kind, string $validity): array
    {
        $files = glob(__DIR__."/../../../contracts/examples/$kind/$validity/*.json");
        self::assertNotEmpty($files);

        return array_combine(array_map('basename', $files), array_map(fn ($f) => [$f], $files));
    }

    public static function validJobs(): array { return self::examples('job', 'valid'); }
    public static function invalidJobs(): array { return self::examples('job', 'invalid'); }
    public static function validResults(): array { return self::examples('result', 'valid'); }
    public static function invalidResults(): array { return self::examples('result', 'invalid'); }

    #[DataProvider('validJobs')]
    public function test_valid_jobs_pass(string $file): void
    {
        $this->assertSame([], Contracts::jobErrors(file_get_contents($file)));
    }

    #[DataProvider('invalidJobs')]
    public function test_invalid_jobs_are_rejected(string $file): void
    {
        $this->assertNotSame([], Contracts::jobErrors(file_get_contents($file)));
    }

    #[DataProvider('validResults')]
    public function test_valid_results_pass(string $file): void
    {
        $this->assertSame([], Contracts::resultErrors('site.check', file_get_contents($file)));
    }

    #[DataProvider('invalidResults')]
    public function test_invalid_results_are_rejected(string $file): void
    {
        $this->assertNotSame([], Contracts::resultErrors('site.check', file_get_contents($file)));
    }

    public function test_invalid_json_is_an_error_not_a_crash(): void
    {
        $this->assertNotSame([], Contracts::jobErrors('{not json'));
    }
}
