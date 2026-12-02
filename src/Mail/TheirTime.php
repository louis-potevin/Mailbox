<?php

declare(strict_types=1);

namespace App\Mail;

/**
 * The time it is now where a sender wrote from, read in the offset of the
 * Date header: worth knowing before calling or expecting an answer.
 */
final class TheirTime
{
    /** People move: an older message says little about where they are. */
    private const string RECENT = '-30 days';

    /**
     * Now, in the sender's offset; null when it says nothing new: an old
     * message, the same offset as ours, or +0000, as often a server's default
     * as a place.
     */
    public static function now(?\DateTimeImmutable $written, \DateTimeImmutable $now, string $ourZone): ?\DateTimeImmutable
    {
        if (null === $written || $written < $now->modify(self::RECENT) || 0 === $written->getOffset()) {
            return null;
        }
        $theirs = $now->setTimezone(new \DateTimeZone($written->format('P')));

        return $theirs->getOffset() === $now->setTimezone(new \DateTimeZone($ourZone))->getOffset() ? null : $theirs;
    }
}
