<?php

declare(strict_types=1);

namespace App\Mail;

/**
 * A mail address with its optional display name.
 */
final readonly class Address implements \Stringable
{
    public function __construct(
        public string $address,
        public string $name = '',
    ) {
    }

    public function label(): string
    {
        return '' === $this->name ? $this->address : $this->name;
    }

    public function __toString(): string
    {
        return '' === $this->name ? $this->address : \sprintf('%s <%s>', $this->name, $this->address);
    }
}
