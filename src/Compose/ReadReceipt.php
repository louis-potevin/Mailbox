<?php

declare(strict_types=1);

namespace App\Compose;

use Symfony\Component\Mime\Address;
use Symfony\Component\Mime\Email;
use Symfony\Component\Mime\Header\Headers;
use Symfony\Component\Mime\Part\AbstractMultipartPart;
use Symfony\Component\Mime\Part\AbstractPart;
use Symfony\Component\Mime\Part\TextPart;

/**
 * A read receipt (RFC 8098), sent only when the reader chooses to: a
 * sentence for people, and the report that mail programs understand.
 */
final class ReadReceipt
{
    public static function build(string $to, string $reader, string $subject, ?string $messageId, string $sentence, \DateTimeImmutable $now): Email
    {
        $report = implode("\r\n", array_filter([
            'Reporting-UA: Mailbox',
            'Original-Recipient: rfc822;'.$reader,
            'Final-Recipient: rfc822;'.$reader,
            null === $messageId || 1 !== preg_match('/^[\x21-\x3b\x3d\x3f-\x7e]{1,500}$/', $messageId) ? null : 'Original-Message-ID: <'.$messageId.'>',
            'Disposition: manual-action/MDN-sent-manually; displayed',
        ]))."\r\n";
        $email = new Email()
            ->to(new Address($to))
            ->subject($subject)
            ->date($now);
        $email->setBody(new class([new TextPart($sentence."\n"), new class($report) extends AbstractPart {
            public function __construct(private readonly string $report)
            {
                parent::__construct();
            }

            public function bodyToString(): string
            {
                return $this->report;
            }

            /** @return \Generator<int, string> */
            public function bodyToIterable(): \Generator
            {
                yield $this->report;
            }

            public function getMediaType(): string
            {
                return 'message';
            }

            public function getMediaSubtype(): string
            {
                return 'disposition-notification';
            }

            public function getPreparedHeaders(): Headers
            {
                $headers = parent::getPreparedHeaders();
                $headers->addTextHeader('Content-Transfer-Encoding', '7bit');

                return $headers;
            }
        }]) extends AbstractMultipartPart {
            /** @param list<AbstractPart> $parts */
            public function __construct(array $parts)
            {
                parent::__construct(...$parts);
            }

            public function getMediaSubtype(): string
            {
                return 'report';
            }

            public function getPreparedHeaders(): Headers
            {
                $headers = parent::getPreparedHeaders();
                $headers->setHeaderParameter('Content-Type', 'report-type', 'disposition-notification');

                return $headers;
            }
        });

        return $email;
    }

    /**
     * A receipt is offered only to a sender whose address was proved (DMARC
     * pass) or who writes from the reader's own domain: a forged sender must
     * not learn that the message was read.
     */
    public static function trusted(?string $authentication, string $to, string $reader): bool
    {
        $domain = static fn (string $address): string => mb_strtolower(substr($address, (int) strrpos($address, '@') + 1));

        return 'pass' === $authentication || $domain($to) === $domain($reader);
    }

    /**
     * Where the sender asks a receipt to go, when it is the sender: a
     * receipt to anyone else would tell a stranger that the message was read.
     *
     * @param list<string> $from
     */
    public static function asked(string $header, array $from): ?string
    {
        if (1 !== preg_match('/<?([^\s<>,;"]+@[^\s<>,;"]+)>?/', $header, $m)) {
            return null;
        }
        $address = mb_strtolower($m[1]);

        return \in_array($address, array_map(mb_strtolower(...), $from), true) ? $address : null;
    }
}
