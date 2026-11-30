<?php

declare(strict_types=1);

namespace App\Imap\Exception;

use App\Imap\Response;

/** The server answered NO or BAD. */
final class CommandFailed extends ImapException
{
    /** Response code, e.g. AUTHENTICATIONFAILED, NONEXISTENT, ALREADYEXISTS (RFC 5530). */
    public ?string $responseCode = null;

    public static function from(Response $response, string $command): self
    {
        $verb = strtok($command, ' ') ?: 'command';
        if ('UID' === strtoupper($verb)) {
            $verb .= ' '.strtok(' ');
        }
        $e = new self(\sprintf('%s failed: %s %s', $verb, $response->status ?? $response->type, $response->text));
        $e->responseCode = \is_array($response->code) && \is_string($response->code[0] ?? null) ? strtoupper($response->code[0]) : null;

        return $e;
    }
}
