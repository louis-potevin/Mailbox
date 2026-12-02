<?php

declare(strict_types=1);

namespace App\Notification;

use App\Entity\Notification;
use App\Entity\Plan;
use App\Repository\NotificationRepository;
use App\Repository\PlanRepository;
use App\Repository\SubscriptionRepository;
use App\Server\AgentException;
use App\Server\MailServerAgent;
use App\Server\ServiceMailer;
use Psr\Log\LoggerInterface;

/**
 * Notices from the people who run the service: to every account, to those
 * of a plan, or to one address. Each account gets its own copy, read or not
 * on its own; a copy by mail can be asked for.
 */
final readonly class Notifier
{
    /** Sending more at once would need a queue. */
    public const int MAX_RECIPIENTS = 20000;

    public function __construct(
        private NotificationRepository $notifications,
        private SubscriptionRepository $subscriptions,
        private PlanRepository $plans,
        private MailServerAgent $agent,
        private ServiceMailer $mailer,
        private LoggerInterface $logger,
    ) {
    }

    /**
     * The accounts an audience means. "all": every account of the server;
     * "plan": the accounts having that plan, earlier versions included (the
     * free plan: every account without another plan); "one": that address,
     * if it is an account.
     *
     * @return list<string>
     *
     * @throws \InvalidArgumentException
     */
    public function recipients(string $audience, ?Plan $plan = null, string $address = ''): array
    {
        return match ($audience) {
            'all' => $this->accounts(),
            'plan' => $this->ofPlan($plan ?? throw new \InvalidArgumentException('Choose a plan.')),
            'one' => $this->one($address),
            default => throw new \InvalidArgumentException('Choose who receives it.'),
        };
    }

    /**
     * @param list<string> $recipients
     *
     * @return string the batch, to find or take back this send
     *
     * @throws \InvalidArgumentException
     */
    public function send(array $recipients, string $title, string $body, string $level, string $link, string $sender, bool $byMail): string
    {
        $title = trim((string) preg_replace('/[\x00-\x1f\x7f]+/u', ' ', $title));
        $body = trim(str_replace("\r\n", "\n", (string) preg_replace('/[\x00-\x09\x0b-\x1f\x7f]+/u', '', $body)));
        $safeLink = Notification::safeLink($link);
        $recipients = array_values(array_unique(array_map(mb_strtolower(...), $recipients)));
        match (true) {
            '' === $title || mb_strlen($title) > Notification::TITLE_MAX => throw new \InvalidArgumentException('Give it a title of at most 120 characters.'),
            mb_strlen($body) > Notification::BODY_MAX => throw new \InvalidArgumentException('The text can have at most 4000 characters.'),
            '' !== trim($link) && '' === $safeLink => throw new \InvalidArgumentException('The link must be a page of this site (starting with /) or an https address.'),
            !\in_array($level, ['info', 'important'], true) => throw new \InvalidArgumentException('Unknown level.'),
            [] === $recipients => throw new \InvalidArgumentException('Nobody would receive it.'),
            \count($recipients) > self::MAX_RECIPIENTS => throw new \InvalidArgumentException('Too many recipients at once.'),
            default => null,
        };
        $batch = bin2hex(random_bytes(8));
        $all = [];
        foreach ($recipients as $recipient) {
            $n = new Notification($recipient, $batch);
            [$n->title, $n->body, $n->level, $n->link, $n->sender] = [$title, $body, $level, $safeLink, mb_strtolower($sender)];
            $all[] = $n;
        }
        $this->notifications->save(...$all);
        if ($byMail && $this->mailer->isConfigured()) {
            foreach ($recipients as $recipient) {
                try {
                    $this->mailer->send($recipient, $title, $body.('' === $safeLink ? '' : "\n\n".$safeLink));
                } catch (AgentException $e) {
                    $this->logger->error('Notification not mailed to {address}: {error}', ['address' => $recipient, 'error' => $e->getMessage()]);
                }
            }
        }

        return $batch;
    }

    /** @return list<string> */
    private function accounts(): array
    {
        if (!$this->agent->isConfigured()) {
            throw new \InvalidArgumentException('Without the mail server agent, accounts are not known: write to one address.');
        }
        $all = [];
        for ($offset = 0; $offset < self::MAX_RECIPIENTS; $offset += 500) {
            $page = $this->agent->accounts('', $offset, 500)['accounts'];
            foreach ($page as $account) {
                if (\is_string($account['address'] ?? null)) {
                    $all[] = $account['address'];
                }
            }
            if (\count($page) < 500) {
                break;
            }
        }

        return $all;
    }

    /** @return list<string> */
    private function ofPlan(Plan $plan): array
    {
        $versions = [$plan, ...$this->plans->earlierVersions($plan)];
        $having = [];
        $others = [];
        foreach ($this->subscriptions->findAll() as $subscription) {
            if (!$subscription->isInForce()) {
                continue;
            }
            if (array_any($versions, static fn (Plan $v): bool => $v === $subscription->plan)) {
                $having[] = $subscription->owner;
            } else {
                $others[] = $subscription->owner;
            }
        }
        // Accounts without a plan of their own have the free one.
        if ($plan->id === $this->plans->free()?->id) {
            $having = [...$having, ...array_diff($this->accounts(), $others)];
        }

        return array_values(array_unique($having));
    }

    /** @return list<string> */
    private function one(string $address): array
    {
        $address = mb_strtolower(trim($address));
        if (false === filter_var($address, \FILTER_VALIDATE_EMAIL)) {
            throw new \InvalidArgumentException('Enter a valid address.');
        }
        if ($this->agent->isConfigured() && !array_any($this->agent->accounts($address, 0, 50)['accounts'], static fn (array $a): bool => ($a['address'] ?? '') === $address)) {
            throw new \InvalidArgumentException('No account has this address.');
        }

        return [$address];
    }
}
