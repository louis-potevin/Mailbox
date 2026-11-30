<?php

declare(strict_types=1);

namespace App\Controller\Api;

use App\Api\ApiProblem;
use Symfony\Component\HttpFoundation\Request;

final class JsonBody
{
    /**
     * @param list<string>|null $fields the only ones known
     *
     * @return array<string, mixed>
     */
    public static function of(Request $request, ?array $fields = null): array
    {
        if ('json' !== $request->getContentTypeFormat()) {
            throw new ApiProblem(415, 'invalid', 'Send JSON: Content-Type: application/json.');
        }
        try {
            $data = json_decode($request->getContent(), true, 32, \JSON_THROW_ON_ERROR);
        } catch (\JsonException) {
            throw new ApiProblem(400, 'invalid', 'The body is not valid JSON.');
        }
        if (!\is_array($data) || ([] !== $data && array_is_list($data))) {
            throw new ApiProblem(400, 'invalid', 'The body must be a JSON object.');
        }

        $unknown = null === $fields ? [] : array_diff(array_map(strval(...), array_keys($data)), $fields);
        if ([] !== $unknown) {
            // A misspelt "dry_run" must not act for real.
            throw ApiProblem::invalid('Unknown field: '.mb_substr(implode(', ', $unknown), 0, 200).'. Known: '.implode(', ', (array) $fields).'.');
        }

        return $data;
    }

    /**
     * @param array<string, mixed> $data
     */
    public static function bool(array $data, string $field): bool
    {
        $value = $data[$field] ?? false;
        if (!\is_bool($value)) {
            throw ApiProblem::invalid($field.': true or false is required.');
        }

        return $value;
    }

    /**
     * @param array<string, mixed> $data
     */
    public static function string(array $data, string $field, bool $required = true): string
    {
        $value = $data[$field] ?? '';
        if (!\is_string($value) || ($required && '' === trim($value))) {
            throw ApiProblem::invalid($field.': a text is required.');
        }

        return $value;
    }
}
