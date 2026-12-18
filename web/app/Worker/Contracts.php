<?php

namespace App\Worker;

use Opis\JsonSchema\Errors\ErrorFormatter;
use Opis\JsonSchema\Validator;
use RuntimeException;

/**
 * Validation against the JSON contracts shared with the worker (repo: contracts/).
 * Inputs are raw JSON so that an empty object stays an object.
 */
class Contracts
{
    public static function directory(): string
    {
        // In the deployed zip the contracts sit in resources/contracts; in the repo, next to web/.
        foreach ([resource_path('contracts'), base_path('../contracts')] as $dir) {
            if (is_file($dir.'/job.schema.json')) {
                return $dir;
            }
        }

        throw new RuntimeException('contracts/job.schema.json not found');
    }

    /** @return list<string> */
    public static function jobErrors(string $json): array
    {
        return self::validate(self::schema('job'), $json);
    }

    /** @return list<string> */
    public static function resultErrors(string $jobType, string $json): array
    {
        $schema = self::schema('result');
        $errors = self::validate($schema, $json);
        $result = json_decode($json);
        if ($errors === [] && $result->status === 'done') {
            $dataSchema = $schema->{'$defs'}->{$jobType} ?? null;
            if ($dataSchema === null) {
                return ["/: no result data contract for job type $jobType"];
            }
            $errors = self::validate($dataSchema, json_encode($result->data));
        }

        return $errors;
    }

    private static function schema(string $name): object
    {
        return json_decode(file_get_contents(self::directory()."/$name.schema.json"), false, 64, JSON_THROW_ON_ERROR);
    }

    /** @return list<string> */
    private static function validate(object $schema, string $json): array
    {
        try {
            $data = json_decode($json, false, 64, JSON_THROW_ON_ERROR);
        } catch (\JsonException) {
            return ['/: invalid JSON'];
        }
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
