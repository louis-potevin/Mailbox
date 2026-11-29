<?php

declare(strict_types=1);

namespace App\Mail;

/**
 * An attachment of an opened message.
 */
final class Attachment
{
    public function __construct(
        /** Position among the message's attachments, used in download URLs. */
        public readonly int $index,
        public readonly string $filename,
        public readonly string $mimeType,
        public readonly int $size,
    ) {
    }

    public function isImage(): bool
    {
        return \in_array($this->mimeType, ['image/png', 'image/jpeg', 'image/gif', 'image/webp'], true);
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
