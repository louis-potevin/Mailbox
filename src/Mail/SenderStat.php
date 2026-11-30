<?php

declare(strict_types=1);

namespace App\Mail;

/**
 * What one sender takes in a folder.
 */
final class SenderStat
{
    public int $messages = 0;
    public int $bytes = 0;
    public int $unread = 0;
    public ?\DateTimeImmutable $latest = null;
    /** A web page to unsubscribe, from the latest message that gives one. */
    public ?string $unsubscribe = null;

    public function __construct(public readonly string $address, public string $name)
    {
    }
}
