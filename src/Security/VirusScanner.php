<?php

declare(strict_types=1);

namespace App\Security;

use Psr\Log\LoggerInterface;
use Symfony\Component\DependencyInjection\Attribute\Autowire;
use Symfony\Contracts\Cache\CacheInterface;
use Symfony\Contracts\Cache\ItemInterface;

/**
 * Asks ClamAV (clamd, INSTREAM) whether some bytes hold malware. The mail
 * server already scans every message on arrival; this second look, when a
 * file is opened or a message imported, catches what was only recognised
 * after it arrived, as the signatures are updated through the day.
 */
final class VirusScanner
{
    private const int CHUNK = 1 << 16;
    /** A verdict on the same bytes is reused for this long. */
    private const int REMEMBER = 3600;

    /** Where clamd listens; empty: no scanner (MAILBOX_CLAMD unset or empty gives null). */
    private readonly string $address;

    public function __construct(
        #[Autowire(param: 'mailbox.clamd')] ?string $address,
        private readonly CacheInterface $cache,
        private readonly LoggerInterface $logger,
    ) {
        $this->address = $address ?? '';
    }

    public function enabled(): bool
    {
        return '' !== $this->address;
    }

    /**
     * The name of what was found, or null when the bytes are clean (or no
     * scanner is configured).
     *
     * @throws ScannerUnavailable when the scanner does not answer
     */
    public function scan(string $bytes): ?string
    {
        if (!$this->enabled() || '' === $bytes) {
            return null;
        }
        $verdict = $this->cache->get('virus.'.hash('sha256', $bytes), function (ItemInterface $item) use ($bytes): string {
            $item->expiresAfter(self::REMEMBER);

            return $this->ask($bytes);
        });

        return '' === $verdict ? null : $verdict;
    }

    /** '' when clean, else the name of the finding. */
    private function ask(string $bytes): string
    {
        $socket = @stream_socket_client($this->address, $code, $error, 5);
        if (false === $socket) {
            $this->logger->error('ClamAV does not answer at {address}: {error}', ['address' => $this->address, 'error' => $error]);
            throw new ScannerUnavailable((string) $error);
        }
        try {
            stream_set_timeout($socket, 120);
            fwrite($socket, "zINSTREAM\0");
            for ($at = 0, $length = \strlen($bytes); $at < $length; $at += self::CHUNK) {
                $chunk = substr($bytes, $at, self::CHUNK);
                fwrite($socket, pack('N', \strlen($chunk)).$chunk);
            }
            fwrite($socket, pack('N', 0));
            $answer = trim((string) stream_get_contents($socket), "\0\r\n ");
        } finally {
            fclose($socket);
        }

        return self::verdict($answer);
    }

    /** Reads clamd's answer: "stream: OK", "stream: Name FOUND" or an error. */
    public static function verdict(string $answer): string
    {
        if (str_ends_with($answer, ' OK')) {
            return '';
        }
        if (1 === preg_match('/^stream: (.+) FOUND$/', $answer, $m)) {
            return mb_substr($m[1], 0, 200);
        }
        // "INSTREAM size limit exceeded", an empty answer...: not known to be clean.
        throw new ScannerUnavailable('' === $answer ? 'No answer.' : mb_substr($answer, 0, 200));
    }
}
