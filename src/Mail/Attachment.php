<?php

declare(strict_types=1);

namespace App\Mail;

/**
 * An attachment of an opened message.
 */
final readonly class Attachment
{
    public function __construct(
        /** Position among the message's attachments, used in download URLs. */
        public int $index,
        public string $filename,
        public string $mimeType,
        public int $size,
        /** What the virus scanner found in it, if anything. */
        public ?string $virus = null,
        /** Whether the scanner looked at it (false when it did not answer). */
        public bool $checked = false,
    ) {
    }

    /**
     * The type a file really has. Many mail programs (Outlook, phones) send
     * PDFs and pictures as "application/octet-stream" or under an old alias:
     * those are recognised from their first bytes, so they still open in the
     * page. Only pictures and PDF are ever recognised this way; nothing is
     * ever turned into HTML, SVG or script.
     */
    public static function typeOf(string $declared, string $bytes): string
    {
        $declared = strtolower(trim($declared));
        $declared = match ($declared) {
            'application/x-pdf', 'application/acrobat', 'applications/vnd.pdf', 'text/pdf', 'text/x-pdf' => 'application/pdf',
            'image/jpg', 'image/pjpeg' => 'image/jpeg',
            'image/x-png' => 'image/png',
            default => $declared,
        };
        if (!\in_array($declared, ['', 'application/octet-stream', 'binary/octet-stream', 'application/binary', 'application/download', 'application/x-download', 'application/force-download', 'application/unknown', 'application/x-unknown'], true)) {
            return $declared;
        }

        return match (true) {
            str_starts_with($bytes, '%PDF-') => 'application/pdf',
            str_starts_with($bytes, "\x89PNG\r\n\x1a\n") => 'image/png',
            str_starts_with($bytes, "\xFF\xD8\xFF") => 'image/jpeg',
            str_starts_with($bytes, 'GIF87a'), str_starts_with($bytes, 'GIF89a') => 'image/gif',
            str_starts_with($bytes, 'RIFF') && 'WEBP' === substr($bytes, 8, 4) => 'image/webp',
            default => 'application/octet-stream',
        };
    }

    public function isImage(): bool
    {
        return \in_array($this->mimeType, ['image/png', 'image/jpeg', 'image/gif', 'image/webp'], true);
    }

    /**
     * How the file can be shown inside the page: a picture, a PDF drawn by
     * PDF.js, plain text, or a forwarded message; null when it is only
     * downloaded.
     */
    public function viewer(): ?string
    {
        return match (true) {
            null !== $this->virus => null,
            $this->isImage() => 'image',
            'application/pdf' === $this->mimeType && $this->size <= 50_000_000 => 'pdf',
            'message/rfc822' === $this->mimeType => 'message',
            \App\Controller\MailboxController::isText($this->mimeType, $this->filename) && $this->size <= 2_000_000 => 'text',
            default => null,
        };
    }

    /** Lucide icon for the file type. */
    public function icon(): string
    {
        return match (true) {
            $this->isImage() => 'lucide:file-image',
            'application/pdf' === $this->mimeType => 'lucide:file-text',
            str_contains($this->mimeType, 'sheet') || str_ends_with($this->filename, '.csv') => 'lucide:file-spreadsheet',
            str_contains($this->mimeType, 'zip') || str_contains($this->mimeType, 'compressed') => 'lucide:file-archive',
            default => 'lucide:file',
        };
    }
}
