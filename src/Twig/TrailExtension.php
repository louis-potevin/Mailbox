<?php

declare(strict_types=1);

namespace App\Twig;

use App\Navigation\Trail;
use Twig\Attribute\AsTwigFunction;

final readonly class TrailExtension
{
    public function __construct(private Trail $trail)
    {
    }

    /**
     * @return array{url: string|null, label: string}
     */
    #[AsTwigFunction('back')]
    public function back(): array
    {
        return $this->trail->back();
    }

    #[AsTwigFunction('came_from_elsewhere')]
    public function elsewhere(): bool
    {
        return $this->trail->cameFromElsewhere();
    }
}
