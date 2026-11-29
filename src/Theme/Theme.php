<?php

declare(strict_types=1);

namespace App\Theme;

/**
 * A complete, validated theme: every token has a value.
 */
final class Theme
{
    /**
     * @param array<string, string> $tokens token value (Token::value) => normalized value
     */
    private function __construct(
        public readonly string $id,
        public readonly string $name,
        public readonly Scheme $scheme,
        public readonly array $tokens,
        public readonly bool $builtin,
    ) {
    }

    /**
     * Builds a theme on top of the defaults of its scheme. Invalid or unknown
     * values are dropped (the default is kept).
     *
     * @param array<string, string> $values
     */
    public static function create(string $id, string $name, Scheme $scheme, array $values, bool $builtin = false): self
    {
        $tokens = $scheme->defaults();
        foreach ($values as $key => $value) {
            $token = Token::tryFrom((string) $key);
            $normalized = null === $token ? null : $token->normalize((string) $value);
            if (null !== $normalized) {
                $tokens[$token->value] = $normalized;
            }
        }

        return new self($id, $name, $scheme, $tokens, $builtin);
    }

    public function value(Token $token): string
    {
        return $this->tokens[$token->value];
    }

    /**
     * CSS declarations, one per token ("--mb-bg: #fff;").
     */
    public function declarations(): string
    {
        $lines = ['color-scheme: '.$this->scheme->value.';'];
        foreach (Token::cases() as $token) {
            $lines[] = sprintf('%s: %s;', $token->cssName(), $token->css($this->value($token)));
        }

        return implode("\n  ", $lines);
    }
}
