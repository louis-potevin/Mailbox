<?php

declare(strict_types=1);

namespace App\Imap;

/**
 * One response line from the server: a tagged status, an untagged response
 * ("* SEARCH 1 2", "* 3 FETCH (...)") or a continuation request ("+").
 */
final class Response
{
    /**
     * @param list<mixed>|null $code     response code of a status line ([UIDVALIDITY 3])
     * @param list<mixed>      $data     parsed values after the response type
     * @param list<self>       $untagged untagged responses received before this tagged one
     */
    public function __construct(
        public readonly string $tag,
        public readonly ?string $status,
        public readonly string $type,
        public readonly ?int $number,
        public readonly ?array $code,
        public readonly string $text,
        public array $data,
        public array $untagged = [],
    ) {
    }

    /**
     * Data of every untagged response of a type.
     *
     * @return list<list<mixed>>
     */
    public function all(string $type): array
    {
        $out = [];
        foreach ($this->untagged as $line) {
            if ($line->type === $type) {
                $out[] = $line->data;
            }
        }

        return $out;
    }

    /**
     * @return list<mixed>|null
     */
    public function first(string $type): ?array
    {
        return $this->all($type)[0] ?? null;
    }
}
