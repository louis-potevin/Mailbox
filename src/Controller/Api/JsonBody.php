<?php

declare(strict_types=1);

namespace App\Controller\Api;

use App\Api\ApiProblem;
use Symfony\Component\HttpFoundation\Request;

final class JsonBody
{
    /**
     * @return array<string, mixed>
     */
    public static function of(Request $request): array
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

        return $data;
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
