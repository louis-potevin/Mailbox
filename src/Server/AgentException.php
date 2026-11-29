<?php

declare(strict_types=1);

namespace App\Server;

/**
 * The mail server agent is missing, unreachable or refused an operation.
 * Extends InvalidArgumentException so forms can show the message.
 */
final class AgentException extends \InvalidArgumentException
{
}
