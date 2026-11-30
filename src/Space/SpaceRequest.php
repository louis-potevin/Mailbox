<?php

declare(strict_types=1);

namespace App\Space;

use Symfony\Component\HttpFoundation\Request;

/**
 * A request whose address may start with a space: "/s/3f9a…/folder/INBOX".
 *
 * The space is taken as the base address of the application. Routes, access
 * rules and controllers see the path without it, and every address they
 * generate carries it: a page of one mailbox only leads to that mailbox.
 */
final class SpaceRequest extends Request
{
    private const string PATTERN = '#^/s/([0-9a-f]{16})(?=[/?]|$)#';

    public function space(): ?string
    {
        return 1 === preg_match(self::PATTERN, $this->getRequestUri(), $m) ? $m[1] : null;
    }

    protected function prepareBaseUrl(): string
    {
        $space = $this->space();

        return null === $space ? parent::prepareBaseUrl() : '/s/'.$space;
    }

    /** Files are at the root whatever the space. */
    protected function prepareBasePath(): string
    {
        return null === $this->space() ? parent::prepareBasePath() : '';
    }
}
