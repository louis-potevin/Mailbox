<?php

declare(strict_types=1);

namespace App\Twig;

use App\Repository\AdventClaimRepository;
use App\Seasonal\Advent;
use App\Seasonal\AdventDoor;
use App\Security\MailUser;
use Psr\Clock\ClockInterface;
use Symfony\Bundle\SecurityBundle\Security;
use Symfony\Contracts\Service\ResetInterface;
use Twig\Attribute\AsTwigFunction;

final class AdventExtension implements ResetInterface
{
    /** @var array{waiting: bool}|false|null */
    private array|false|null $today = null;

    public function __construct(
        private readonly AdventDoor $door,
        private readonly AdventClaimRepository $claims,
        private readonly Security $security,
        private readonly ClockInterface $clock,
    ) {
    }

    public function reset(): void
    {
        $this->today = null;
    }

    /**
     * The calendar, while it runs, for the person signed in: whether today's
     * door still waits.
     *
     * @return array{waiting: bool}|null
     */
    #[AsTwigFunction('advent')]
    public function today(): ?array
    {
        if (null === $this->today) {
            $user = $this->security->getUser();
            $now = $this->clock->now();
            $this->today = $user instanceof MailUser && $this->door->isOpen($now)
                ? ['waiting' => !isset($this->claims->opened($user->getAddress(), Advent::year($now))[Advent::day($now) ?? 0])]
                : false;
        }

        return $this->today ?: null;
    }
}
