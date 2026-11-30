<?php

declare(strict_types=1);

namespace App\Documentation;

final readonly class Page
{
    /**
     * @param list<array{id: string, title: string}> $sections
     */
    public function __construct(
        public string $title,
        public string $description,
        public string $html,
        public array $sections,
    ) {
    }
}
