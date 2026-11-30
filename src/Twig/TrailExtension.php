<?php

declare(strict_types=1);

namespace App\Twig;

use App\Navigation\Trail;
use App\Security\MailKey;
use Symfony\Bundle\SecurityBundle\Security;
use Symfony\Component\HttpFoundation\RequestStack;
use Twig\Attribute\AsTwigFunction;

final readonly class TrailExtension
{
    public function __construct(
        private Trail $trail,
        private Security $security,
        private RequestStack $requests,
    ) {
    }

    /**
     * @return array{url: string|null, label: string}
     */
    #[AsTwigFunction('back')]
    public function back(?string $part = null): array
    {
        return $this->trail->back($part);
    }

    #[AsTwigFunction('came_from')]
    public function from(): ?string
    {
        return $this->trail->from();
    }

    #[AsTwigFunction('came_from_elsewhere')]
    public function elsewhere(): bool
    {
        return $this->trail->cameFromElsewhere();
    }

    /** Help, news, plans: for who is signed in, in the application itself. */
    #[AsTwigFunction('inside')]
    public function inside(): bool
    {
        $request = $this->requests->getMainRequest();

        return $this->security->isGranted('ROLE_USER') && null !== $request && $request->hasPreviousSession() && true !== $request->getSession()->get(MailKey::LOCKED);
    }
}
