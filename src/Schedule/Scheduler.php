<?php

declare(strict_types=1);

namespace App\Schedule;

use App\Compose\ComposeException;
use App\Compose\Composer;
use App\Compose\Draft;
use App\Entity\ScheduledMessage;
use App\Entity\UserSettings;
use App\Repository\ScheduledMessageRepository;
use App\Security\SecretBox;
use App\Server\AgentException;
use App\Server\MailServerAgent;
use App\Server\SecurityNotifier;
use Symfony\Component\DependencyInjection\Attribute\Autowire;

/** Messages that leave later. */
final readonly class Scheduler
{
    private const int MAX_BYTES = 10_000_000;
    private const int MAX_WAITING = 100;
    private const int MAX_FAILURES = 5;

    public function __construct(
        private ScheduledMessageRepository $messages,
        private Composer $composer,
        private MailServerAgent $agent,
        private SecretBox $box,
        private SecurityNotifier $notifier,
        #[Autowire(env: 'MAILBOX_TIMEZONE')] private string $timezone,
    ) {
    }

    /** Only this server can send for its accounts without them. */
    public function isAvailable(): bool
    {
        return $this->agent->isConfigured();
    }

    /** A day and time written in the time zone of the service. */
    public function at(string $value): \DateTimeImmutable
    {
        $at = \DateTimeImmutable::createFromFormat('!Y-m-d\TH:i', substr($value, 0, 16), new \DateTimeZone($this->timezone));
        if (false === $at || $at < new \DateTimeImmutable('+1 minute')) {
            throw new ComposeException('Choose a moment to come.');
        }
        if ($at > new \DateTimeImmutable('+1 year')) {
            throw new ComposeException('At most one year ahead.');
        }

        return $at->setTimezone(new \DateTimeZone('UTC'));
    }

    /**
     * @return array<string, \DateTimeImmutable> label => moment
     */
    public function suggestions(): array
    {
        $now = new \DateTimeImmutable('now', new \DateTimeZone($this->timezone));
        $evening = $now->setTime(18, 0);

        return array_filter([
            'This evening' => $evening > $now->modify('+30 minutes') ? $evening : null,
            'Tomorrow morning' => $now->modify('+1 day')->setTime(8, 0),
            'Monday morning' => $now->modify('next monday')->setTime(8, 0),
        ]);
    }

    public function schedule(Draft $draft, UserSettings $settings, string $owner, \DateTimeImmutable $at): ScheduledMessage
    {
        if (\count($this->messages->forOwner($owner)) >= self::MAX_WAITING) {
            throw new ComposeException('At most {n} messages can wait.', ['n' => self::MAX_WAITING]);
        }
        $prepared = $this->composer->prepare($draft, $settings, $at);
        $content = (string) json_encode($prepared + ['reply' => [$draft->replyPath, $draft->replyUid, $draft->mode]], \JSON_INVALID_UTF8_SUBSTITUTE);
        if (\strlen($prepared['raw']) > self::MAX_BYTES) {
            throw new ComposeException('A message sent later is limited to {n} MB.', ['n' => self::MAX_BYTES / 1_000_000]);
        }
        $message = new ScheduledMessage($owner, $at);
        $message->sealed = $this->box->seal('scheduled:'.$message->id, $content);
        $this->messages->save($message);
        $this->composer->finish($draft);

        return $message;
    }

    /**
     * @return list<array{id: string, at: \DateTimeImmutable, status: string, error: string, subject: string, to: string}>
     */
    public function list(string $owner): array
    {
        return array_map(function (ScheduledMessage $m): array {
            $content = $this->open($m);

            return ['id' => $m->id, 'at' => $m->sendAt, 'status' => $m->status, 'error' => $m->error, 'subject' => (string) ($content['subject'] ?? ''), 'to' => implode(', ', \array_slice((array) ($content['recipients'] ?? []), 0, 5))];
        }, $this->messages->forOwner($owner));
    }

    public function count(string $owner): int
    {
        return \count($this->messages->forOwner($owner));
    }

    /** Back to Drafts; false when it is already leaving. */
    public function cancel(ScheduledMessage $message): bool
    {
        $content = $this->open($message);
        // "cancelled" first, so that no worker sends it meanwhile.
        if (null === $content || !$this->messages->claim($message->id, 'cancelled')) {
            return false;
        }
        $this->composer->restoreDraft((string) base64_decode((string) $content['draft'], true));
        $this->messages->remove($message);

        return true;
    }

    public function move(ScheduledMessage $message, \DateTimeImmutable $at): void
    {
        $message->sendAt = $at;
        $message->status = ScheduledMessage::WAITING;
        $message->failures = 0;
        $message->error = '';
        $this->messages->save($message);
    }

    /** Sends what is due, one by one. */
    public function sendDue(): bool
    {
        $message = $this->messages->take();
        if (null === $message) {
            return false;
        }
        $content = $this->open($message);
        if (null === $content) {
            $message->status = ScheduledMessage::FAILED;
            $message->error = 'This message cannot be read any more.';
            $this->messages->save($message);

            return true;
        }
        try {
            $this->agent->sendScheduled($message->owner, array_map(strval(...), array_values((array) $content['recipients'])), self::dated((string) $content['raw'], new \DateTimeImmutable('now', new \DateTimeZone($this->timezone))));
            $this->messages->remove($message);
        } catch (AgentException $e) {
            ++$message->failures;
            $message->error = mb_substr($e->getMessage(), 0, 300);
            $message->status = $message->failures >= self::MAX_FAILURES ? ScheduledMessage::FAILED : ScheduledMessage::WAITING;
            $message->sendAt = new \DateTimeImmutable('+'.(2 ** $message->failures).' minutes');
            $this->messages->save($message);
            if (ScheduledMessage::FAILED === $message->status) {
                $this->notifier->alert($message->owner, 'A scheduled message was not sent', 'A message you had scheduled could not be sent. You will find it in Scheduled.');
            }
        }

        return true;
    }

    /** Dated of the moment it leaves, which may not be the one first chosen. */
    private static function dated(string $raw, \DateTimeImmutable $now): string
    {
        [$head, $body] = explode("\r\n\r\n", (string) base64_decode($raw, true), 2) + [1 => ''];
        $head = (string) preg_replace('/^Date:[^\r\n]*(?:\r\n[ \t][^\r\n]*)*/mi', 'Date: '.$now->format(\DATE_RFC2822), $head, 1);

        return base64_encode($head."\r\n\r\n".$body);
    }

    /**
     * @return array<string, mixed>|null
     */
    private function open(ScheduledMessage $message): ?array
    {
        $content = json_decode((string) $this->box->open('scheduled:'.$message->id, $message->sealed), true);

        return \is_array($content) ? $content : null;
    }
}
