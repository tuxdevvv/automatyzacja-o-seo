<?php

namespace App\Worker;

use Opis\JsonSchema\Errors\ErrorFormatter;
use Opis\JsonSchema\Validator;
use RuntimeException;

/**
 * Validates queue jobs against the contract shared with the worker (contracts/job.schema.json).
 */
class JobContract
{
    public static function directory(): string
    {
        // In the deployed zip the contracts sit in resources/contracts; in the repo, next to web/.
        foreach ([resource_path('contracts'), base_path('../contracts')] as $dir) {
            if (is_file($dir.'/job.schema.json')) {
                return $dir;
            }
        }

        throw new RuntimeException('Brak contracts/job.schema.json');
    }

    /**
     * Takes raw JSON so that an empty object stays an object (a PHP [] would become a JSON array).
     *
     * @return list<string> contract violations; empty when the job is valid
     */
    public static function errors(string $json): array
    {
        $schema = file_get_contents(self::directory().'/job.schema.json');
        $data = json_decode($json, false, 64, JSON_THROW_ON_ERROR);

        $result = (new Validator)->validate($data, $schema);
        if ($result->isValid()) {
            return [];
        }

        $errors = [];
        foreach ((new ErrorFormatter)->format($result->error(), true) as $path => $messages) {
            foreach ($messages as $message) {
                $errors[] = "$path: $message";
            }
        }

        return $errors;
    }
}
