<?php

declare(strict_types=1);

namespace App\Imap;

/**
 * One part of a message's MIME structure, read from BODYSTRUCTURE (RFC 3501
 * section 7.4.2) without downloading the message.
 */
final class BodyPart
{
    /**
     * @param list<self> $children parts of a multipart
     */
    public function __construct(
        /** Section number for BODY[...]: "1", "2.1"… */
        public readonly string $section,
        public readonly string $type,
        public readonly string $subtype,
        public readonly ?string $charset,
        public readonly string $encoding,
        public readonly int $size,
        public readonly ?string $filename,
        /** "attachment", "inline" or null. */
        public readonly ?string $disposition,
        public readonly ?string $contentId,
        public readonly array $children = [],
    ) {
    }

    /**
     * @param list<mixed> $structure the BODYSTRUCTURE value
     */
    public static function parse(array $structure, string $section = ''): self
    {
        // Multipart: (part)(part)... "subtype" (params) (disposition) ...
        if (isset($structure[0]) && \is_array($structure[0])) {
            $children = [];
            $i = 0;
            while (isset($structure[$i]) && \is_array($structure[$i])) {
                $children[] = self::parse($structure[$i], ('' === $section ? '' : $section.'.').($i + 1));
                ++$i;
            }
            $subtype = strtolower(ImapClient::string($structure[$i] ?? 'mixed'));

            return new self('' === $section ? 'TEXT' : $section, 'multipart', $subtype, null, '7bit', 0, null, null, null, $children);
        }

        $type = strtolower(ImapClient::string($structure[0] ?? 'text'));
        $subtype = strtolower(ImapClient::string($structure[1] ?? 'plain'));
        $params = self::params($structure[2] ?? null);
        $extension = 'text' === $type ? 8 : ('message' === $type && 'rfc822' === $subtype ? 10 : 7);
        // Extension fields: md5, then disposition ("attachment" ("filename" "x")).
        $dispositionField = $structure[$extension + 1] ?? null;
        $disposition = null;
        $dispositionParams = [];
        if (\is_array($dispositionField)) {
            $disposition = strtolower(ImapClient::string($dispositionField[0] ?? ''));
            $dispositionParams = self::params($dispositionField[1] ?? null);
        }
        $filename = $dispositionParams['filename'] ?? $params['name'] ?? null;

        return new self(
            section: '' === $section ? '1' : $section,
            type: $type,
            subtype: $subtype,
            charset: $params['charset'] ?? null,
            encoding: strtolower(ImapClient::string($structure[5] ?? '7bit')),
            size: (int) ($structure[6] ?? 0),
            filename: null === $filename ? null : self::decodeWords($filename),
            disposition: '' === $disposition ? null : $disposition,
            contentId: null === ($structure[3] ?? null) ? null : trim(ImapClient::string($structure[3]), '<>'),
        );
    }

    public function mimeType(): string
    {
        return $this->type.'/'.$this->subtype;
    }

    /**
     * Parts a reader would call attachments: named or marked as such, and
     * not an image embedded in the HTML (referenced by Content-ID).
     *
     * @return list<self>
     */
    public function attachments(): array
    {
        if ([] !== $this->children) {
            $out = [];
            foreach ($this->children as $child) {
                array_push($out, ...$child->attachments());
            }

            return $out;
        }
        $isAttachment = 'attachment' === $this->disposition
            || (null !== $this->filename && 'inline' !== $this->disposition)
            || (null !== $this->filename && null === $this->contentId && 'text' !== $this->type);

        return $isAttachment ? [$this] : [];
    }

    /**
     * The first text part of a subtype, for previews.
     */
    public function findText(string $subtype): ?self
    {
        if ([] === $this->children) {
            return 'text' === $this->type && $subtype === $this->subtype && 'attachment' !== $this->disposition ? $this : null;
        }
        foreach ($this->children as $child) {
            if (null !== $found = $child->findText($subtype)) {
                return $found;
            }
        }

        return null;
    }

    /**
     * @return array<string, string>
     */
    private static function params(mixed $list): array
    {
        if (!\is_array($list)) {
            return [];
        }
        $params = [];
        for ($i = 0; $i + 1 < \count($list); $i += 2) {
            $params[strtolower(ImapClient::string($list[$i]))] = ImapClient::string($list[$i + 1]);
        }
        // RFC 2231 continuations and encodings: filename*=utf-8''r%C3%A9sum%C3%A9.pdf
        foreach ($params as $key => $value) {
            if (str_ends_with($key, '*') && preg_match("/^([^']*)'[^']*'(.*)$/", $value, $m)) {
                $decoded = rawurldecode($m[2]);
                $params[rtrim($key, '*')] = '' === $m[1] || 0 === strcasecmp($m[1], 'utf-8') ? $decoded : (mb_convert_encoding($decoded, 'UTF-8', $m[1]) ?: $decoded);
            }
        }

        return $params;
    }

    private static function decodeWords(string $value): string
    {
        return str_contains($value, '=?') ? mb_decode_mimeheader($value) : $value;
    }
}
