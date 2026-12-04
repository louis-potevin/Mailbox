<?php

declare(strict_types=1);

namespace App\Twig;

use App\Beta\Feature;
use App\Beta\Features;
use App\Beta\LinkCheck;
use App\Beta\TrackerCheck;
use App\News\News;
use App\Schedule\Scheduler;
use App\Security\MailUser;
use Symfony\Bundle\SecurityBundle\Security;
use Twig\Attribute\AsTwigFunction;

final readonly class BetaExtension
{
    public function __construct(
        private Security $security,
        private Features $features,
        private Scheduler $scheduler,
        private News $news,
    ) {
    }

    #[AsTwigFunction('beta')]
    public function beta(string $feature): bool
    {
        $user = $this->security->getUser();

        return $user instanceof MailUser && $this->features->isOn(Feature::from($feature), $user->getAddress());
    }

    #[AsTwigFunction('beta_offered')]
    public function offered(): bool
    {
        return [] !== $this->features->offered();
    }

    #[AsTwigFunction('scheduled_count')]
    public function scheduled(): int
    {
        $user = $this->security->getUser();

        return $user instanceof MailUser ? $this->scheduler->count($user->getAddress()) : 0;
    }

    /**
     * @return list<array{shown: string, real: string}>
     */
    #[AsTwigFunction('misleading_links')]
    public function links(string $html): array
    {
        return LinkCheck::misleading($html);
    }

    /**
     * @return list<string>
     */
    #[AsTwigFunction('hidden_trackers')]
    public function trackers(string $html): array
    {
        return TrackerCheck::trackers($html);
    }

    #[AsTwigFunction('unread_news')]
    public function unreadNews(): bool
    {
        $user = $this->security->getUser();

        return $user instanceof MailUser && $this->news->isUnread($user->getAddress());
    }
}
