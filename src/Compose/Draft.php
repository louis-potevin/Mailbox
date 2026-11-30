<?php

declare(strict_types=1);

namespace App\Compose;

use Symfony\Component\HttpFoundation\File\UploadedFile;
use Symfony\Component\HttpFoundation\Request;

/**
 * A message being written, as the compose form holds it.
 */
final class Draft
{
    /** One of the account's addresses; empty for the main one. */
    public string $from = '';

    public string $to = '';
    public string $cc = '';
    public string $bcc = '';
    public string $subject = '';
    /** Body from the editor (sanitized before use). */
    public string $html = '';

    /** Quoted or forwarded message, kept out of the editor (sanitized before use). */
    public string $quote = '';

    /** Message-ID this one answers, and the thread's References. */
    public ?string $inReplyTo = null;
    /** @var list<string> */
    public array $references = [];

    /** Original being replied to or forwarded (to flag it afterwards). */
    public ?string $replyPath = null;
    public ?int $replyUid = null;
    /** "reply", "all", "forward" or null for a new message. */
    public ?string $mode = null;

    /** Message whose attachments can be kept (forwarded original, or the saved draft). */
    public ?string $sourcePath = null;
    public ?int $sourceUid = null;
    /** @var list<int> indexes of the source's attachments to keep */
    public array $keep = [];
    /** @var list<array{index: int, filename: string, size: int, mimeType: string}> shown in the form */
    public array $sourceAttachments = [];

    /** @var list<UploadedFile> */
    public array $uploads = [];

    /** @var list<string> files the server could not receive (too large, interrupted) */
    public array $rejected = [];

    /** UID of this draft in the Drafts folder, once saved. */
    public ?int $draftUid = null;

    public static function fromRequest(Request $request): self
    {
        $p = $request->getPayload();
        $draft = new self();
        $draft->from = mb_strtolower(self::line($p->getString('from')));
        $draft->to = self::line($p->getString('to'));
        $draft->cc = self::line($p->getString('cc'));
        $draft->bcc = self::line($p->getString('bcc'));
        $draft->subject = mb_substr(self::line($p->getString('subject')), 0, 300);
        $draft->html = mb_substr($p->getString('html'), 0, 40_000_000);
        $draft->quote = mb_substr($p->getString('quote'), 0, 2_000_000);
        $draft->inReplyTo = self::messageId($p->getString('in_reply_to'));
        $draft->references = array_values(array_filter(array_map(self::messageId(...), explode(' ', $p->getString('references')))));
        $draft->replyPath = $p->getString('reply_path') ?: null;
        $draft->replyUid = self::int($p->getString('reply_uid'));
        $draft->mode = \in_array($p->getString('mode'), ['reply', 'all', 'forward'], true) ? $p->getString('mode') : null;
        $draft->sourcePath = $p->getString('source_path') ?: null;
        $draft->sourceUid = self::int($p->getString('source_uid'));
        $draft->keep = array_values(array_map(intval(...), $p->all('keep')));
        $draft->draftUid = self::int($p->getString('draft_uid'));
        foreach ($request->files->all('attachments') as $file) {
            if (!$file instanceof UploadedFile) {
                continue;
            }
            // Never send a message without a file its author attached.
            if (!$file->isValid()) {
                $draft->rejected[] = $file->getClientOriginalName();
            } else {
                $draft->uploads[] = $file;
            }
        }

        return $draft;
    }

    public function isEmpty(): bool
    {
        return '' === $this->to.$this->cc.$this->bcc.$this->subject && '' === trim(strip_tags($this->html)) && [] === $this->uploads;
    }

    /** Hidden numeric fields may be empty: no number then. */
    private static function int(string $value): ?int
    {
        return ctype_digit($value) && (int) $value > 0 ? (int) $value : null;
    }

    private static function line(string $value): string
    {
        return trim(str_replace(["\r", "\n", "\0"], ' ', $value));
    }

    private static function messageId(string $value): ?string
    {
        $value = trim($value, " <>\t");

        return 1 === preg_match('/^[^<>\s@]{1,200}@[^<>\s@]{1,200}$/', $value) ? $value : null;
    }
}
