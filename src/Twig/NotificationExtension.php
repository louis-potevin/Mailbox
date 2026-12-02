<?php

declare(strict_types=1);

namespace App\Twig;

use App\Entity\Notification;
use App\Repository\NotificationRepository;
use App\Security\MailUser;
use Symfony\Bundle\SecurityBundle\Security;
use Symfony\Contracts\Service\ResetInterface;
use Twig\Attribute\AsTwigFunction;

final class NotificationExtension implements ResetInterface
{
    /** @var array<string, int> */
    private array $counts = [];

    public function __construct(private readonly Security $security, private readonly NotificationRepository $notifications)
    {
    }

    public function reset(): void
    {
        $this->counts = [];
    }

    #[AsTwigFunction('unread_notifications')]
    public function unread(): int
    {
        $user = $this->security->getUser();
        if (!$user instanceof MailUser) {
            return 0;
        }

        return $this->counts[$user->getAddress()] ??= $this->notifications->unread($user->getAddress());
    }

    /** @return list<Notification> */
    #[AsTwigFunction('latest_notifications')]
    public function latest(int $limit = 5): array
    {
        $user = $this->security->getUser();

        return $user instanceof MailUser ? $this->notifications->forRecipient($user->getAddress(), $limit) : [];
    }
}
