<?php

declare(strict_types=1);

namespace App\Api;

use App\Entity\ApiToken;
use App\Repository\ApiTokenRepository;
use App\Security\MailKey;
use App\Security\SecretBox;
use App\Server\MailServerAgent;
use App\Server\SecurityNotifier;

/**
 * Creates, renews and ends the access of programs.
 *
 * Each access has its own mail server password, random and sealed with the
 * token: the mail server refuses it as soon as the access ends, whatever
 * happens to this application.
 */
final readonly class TokenManager
{
    public const string PERSONAL = 'mbx_pat_';
    public const string ACCESS = 'mbx_oat_';
    public const string REFRESH = 'mbx_ort_';
    public const int ACCESS_LIFETIME = 3600;
    private const string REFRESH_LIFETIME = '+90 days';

    public function __construct(
        private ApiTokenRepository $tokens,
        private MailServerAgent $agent,
        private SecretBox $box,
        private SecurityNotifier $notifier,
        private MailKey $mailKey,
    ) {
    }

    public function isAvailable(): bool
    {
        return $this->agent->isConfigured();
    }

    /**
     * @param list<string> $scopes
     *
     * @return string the token, to show once
     */
    public function create(string $owner, string $name, array $scopes, ?\DateTimeImmutable $expiresAt): string
    {
        $access = new ApiToken($owner, $name, $scopes);
        $access->expiresAt = $expiresAt;
        $token = self::generate(self::PERSONAL);
        $this->attach($access, $token, $this->newPassword($access, $this->mailKey->current()));
        $this->tokens->save($access);
        $this->notifier->alert($owner, 'New API token', 'An API token was created for your account: {name} ({scopes}).', ['name' => $name, 'scopes' => implode(', ', $scopes)]);

        return $token;
    }

    /**
     * @param list<string> $scopes
     *
     * @return array{access: string, refresh: string, id: string}
     */
    public function connect(string $owner, string $name, string $clientId, array $scopes, string $resource, #[\SensitiveParameter] ?string $mailKey): array
    {
        $access = new ApiToken($owner, $name, $scopes);
        $access->clientId = $clientId;
        $access->resource = $resource;
        $pair = $this->issue($access, $this->newPassword($access, $mailKey));
        $this->notifier->alert($owner, 'Application connected', 'An application was connected to your account: {name} ({scopes}).', ['name' => $name, 'scopes' => implode(', ', $scopes)]);

        return $pair + ['id' => $access->id];
    }

    /**
     * Exchanges a refresh token. Each works once; a second use means that
     * someone else has it, and ends the access.
     *
     * @param list<string>|null $scopes fewer scopes, or null to keep them
     *
     * @return array{access: string, refresh: string, scopes: list<string>}|null
     */
    public function refresh(#[\SensitiveParameter] string $refresh, string $clientId, ?array $scopes): ?array
    {
        $digest = hash('sha256', $refresh);
        $stolen = $this->tokens->findOneBy(['previousRefreshDigest' => $digest]);
        if (null !== $stolen) {
            $this->revoke($stolen);
            $this->notifier->alert($stolen->owner, 'Application disconnected', 'The access of {name} was used twice in a suspicious way. It was ended; connect the application again if you use it.', ['name' => $stolen->name]);

            return null;
        }
        $access = $this->tokens->findOneBy(['refreshDigest' => $digest]);
        if (null === $access || $access->clientId !== $clientId || null === $access->refreshSealed || $access->refreshExpiresAt <= new \DateTimeImmutable()) {
            return null;
        }
        $password = $this->box->openWith('api', $refresh, $access->refreshSealed);
        if (null === $password) {
            return null;
        }
        if (null !== $scopes) {
            $access->scopes = array_values(array_intersect($access->scopes, $scopes)) ?: $access->scopes;
        }
        $access->previousRefreshDigest = $digest;

        return $this->issue($access, $password) + ['scopes' => $access->scopes];
    }

    /** The mail server password of a token. */
    public function password(ApiToken $access, #[\SensitiveParameter] string $token): ?string
    {
        return $this->box->openWith('api', $token, $access->sealed);
    }

    public function revoke(ApiToken $access): void
    {
        $this->agent->deleteAppPassword($access->owner, $access->id);
        $this->tokens->remove($access);
    }

    public function revokeByToken(#[\SensitiveParameter] string $token): void
    {
        $access = $this->tokens->byToken($token) ?? $this->tokens->findOneBy(['refreshDigest' => hash('sha256', $token)]);
        if (null !== $access) {
            $this->revoke($access);
        }
    }

    public function revokeById(string $id): void
    {
        $access = $this->tokens->find($id);
        if (null !== $access) {
            $this->revoke($access);
        }
    }

    public function touch(ApiToken $access, string $ip): void
    {
        if (null === $access->usedAt || $access->usedAt < new \DateTimeImmutable('-1 minute')) {
            $access->usedAt = new \DateTimeImmutable();
            $access->usedFrom = $ip;
            $this->tokens->save($access);
        }
    }

    /**
     * Recognisable (secret scanners find it in published code) and checkable
     * without a lookup: 40 random characters, then a checksum.
     */
    public static function generate(string $prefix): string
    {
        $alphabet = '0123456789ABCDEFGHIJKLMNOPQRSTUVWXYZabcdefghijklmnopqrstuvwxyz';
        $random = '';
        for ($i = 0; $i < 40; ++$i) {
            $random .= $alphabet[random_int(0, 61)];
        }

        return $prefix.$random.self::checksum($prefix.$random);
    }

    public static function isWellFormed(string $token): bool
    {
        return 1 === preg_match('/^(mbx_(?:pat|oat|ort)_[0-9A-Za-z]{40})([0-9a-f]{8})$/', $token, $m) && hash_equals(self::checksum($m[1]), $m[2]);
    }

    private static function checksum(string $value): string
    {
        return hash('crc32b', $value);
    }

    /**
     * @return array{access: string, refresh: string}
     */
    private function issue(ApiToken $access, #[\SensitiveParameter] string $password): array
    {
        $token = self::generate(self::ACCESS);
        $refresh = self::generate(self::REFRESH);
        $this->attach($access, $token, $password);
        $access->expiresAt = new \DateTimeImmutable('+'.self::ACCESS_LIFETIME.' seconds');
        $access->refreshDigest = hash('sha256', $refresh);
        $access->refreshSealed = $this->box->sealWith('api', $refresh, $password);
        $access->refreshExpiresAt = new \DateTimeImmutable(self::REFRESH_LIFETIME);
        $this->tokens->save($access);

        return ['access' => $token, 'refresh' => $refresh];
    }

    private function attach(ApiToken $access, #[\SensitiveParameter] string $token, #[\SensitiveParameter] string $password): void
    {
        $access->digest = hash('sha256', $token);
        $access->hint = substr($token, -4);
        $access->sealed = $this->box->sealWith('api', $token, $password);
    }

    private function newPassword(ApiToken $access, #[\SensitiveParameter] ?string $mailKey): string
    {
        $password = bin2hex(random_bytes(24));
        $this->agent->createAppPassword($access->owner, $access->id, \in_array(Scope::MailSend->value, $access->scopes, true) ? 'all' : 'imap', $password, $mailKey);

        return $password;
    }
}
