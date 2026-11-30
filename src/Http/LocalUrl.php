<?php

declare(strict_types=1);

namespace App\Http;

/**
 * Addresses a form may send the user back to: pages of this application.
 */
final class LocalUrl
{
    /**
     * The address when it is a local path, else null. Browsers drop tabs and
     * line breaks and read backslashes as slashes, so none is accepted.
     */
    public static function check(string $url): ?string
    {
        return 1 === preg_match('~^/(?!/)[^\x00-\x20\x7f\\\\]*$~', $url) ? $url : null;
    }
}
