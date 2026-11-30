<?php

declare(strict_types=1);

namespace App\Security\TwoFactor;

use App\Entity\AppPassword;
use App\Entity\TwoFactor;
use App\Repository\AppPasswordRepository;
use App\Repository\TwoFactorRepository;
use App\Security\Credentials;
use App\Security\MailKey;
use App\Security\MailPassword;
use App\Security\MailUser;
use App\Security\SecretBox;
use App\Server\MailServerAgent;
use App\Server\SecurityNotifier;
use OTPHP\TOTP;
use Psr\Clock\ClockInterface;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * Turns two-step verification on and off, and manages what goes with it:
 * recovery codes, trusted browsers, application passwords.
 */
final readonly class TwoFactorManager
{
    public const int RECOVERY_CODES = 10;

    public function __construct(
        private TwoFactorRepository $twoFactor,
        private AppPasswordRepository $appPasswords,
        private MailPassword $passwords,
        private MailServerAgent $agent,
        private Credentials $credentials,
        private MailKey $mailKey,
        private SecretBox $box,
        private SecurityNotifier $notifier,
        private ClockInterface $clock,
    ) {
    }

    /**
     * For an authenticator application, not saved yet.
     *
     * @param string|null $secret null for a new one
     */
    public function newTotp(string $address, string $issuer, ?string $secret = null): TOTP
    {
        $totp = null === $secret || '' === $secret ? TOTP::generate($this->clock, 20) : TOTP::createFromSecret($secret, $this->clock);
        $totp->setLabel($address ?: 'account');
        $totp->setIssuer(str_replace(':', ' ', $issuer) ?: 'Mailbox');

        return $totp;
    }

    public function checkTotp(string $secret, string $code): bool
    {
        return '' !== $secret && 1 === preg_match('/^\d{6}$/', $code) && TOTP::createFromSecret($secret, $this->clock)->verify($code, null, 15);
    }

    /**
     * Adds (or replaces) a method. The first one turns the second step on.
     *
     * @param string $method one of TwoFactor::METHODS
     *
     * @return list<string> recovery codes to show, when they were just created
     */
    public function enable(string $address, string $method, #[\SensitiveParameter] string $value): array
    {
        $settings = $this->twoFactor->forOwnerOrNew($address);
        $first = !$settings->isEnabled();
        match ($method) {
            'totp' => $settings->totpSecret = $this->box->seal('totp', $value),
            'email' => $settings->email = mb_strtolower($value),
            'sms' => $settings->phone = $value,
            default => throw new \InvalidArgumentException('Unknown method.'),
        };
        $settings->preferred = $first ? $method : $settings->preferred;
        $codes = [];
        if ([] === $settings->recoveryCodes) {
            $codes = $this->setRecoveryCodes($settings);
        }
        $this->save($settings);
        $this->notifier->alert($address, 'Two-step verification changed', 'A verification method was added to your account: {method}.', ['method' => ['totp' => 'Authenticator application', 'email' => 'Code by mail', 'sms' => 'Code by SMS'][$method]]);

        return $codes;
    }

    /**
     * Removes a method. Without any left, everything is turned off and the
     * mail server gets the account's password back.
     *
     * @param string $password the account's password, just typed
     *
     * @return bool whether the second step is still on
     */
    public function disable(Request $request, Response $response, string $address, string $method, #[\SensitiveParameter] string $password): bool
    {
        $settings = $this->twoFactor->forOwnerOrNew($address);
        match ($method) {
            'totp' => $settings->totpSecret = null,
            'email' => $settings->email = null,
            'sms' => $settings->phone = null,
            default => throw new \InvalidArgumentException('Unknown method.'),
        };
        if (!$settings->isEnabled()) {
            if ($settings->derivedPassword) {
                $this->agent->setServerPassword($address, $password, $this->mailKey->current());
                $settings->derivedPassword = false;
                $this->credentials->change($request, $response, $address, $password);
            }
            $settings->recoveryCodes = [];
            ++$settings->trustedVersion;
        }
        $this->save($settings);
        $this->notifier->alert($address, 'Two-step verification changed', 'A verification method was removed from your account: {method}.', ['method' => ['totp' => 'Authenticator application', 'email' => 'Code by mail', 'sms' => 'Code by SMS'][$method]]);

        return $settings->isEnabled();
    }

    /**
     * From now on the account's password alone opens nothing outside this
     * application: mail applications need their own passwords.
     */
    public function protectMailServer(Request $request, Response $response, string $address, #[\SensitiveParameter] string $password): void
    {
        $settings = $this->twoFactor->forOwnerOrNew($address);
        if ($settings->derivedPassword || !$this->agent->isConfigured()) {
            return;
        }
        $derived = $this->passwords->derive($address, $password);
        $this->agent->setServerPassword($address, $derived, $this->mailKey->current());
        $settings->derivedPassword = true;
        $this->save($settings);
        $this->credentials->change($request, $response, $address, $derived);
    }

    /**
     * @return list<string>
     */
    public function renewRecoveryCodes(string $address): array
    {
        $settings = $this->twoFactor->forOwnerOrNew($address);
        $codes = $this->setRecoveryCodes($settings);
        $this->save($settings);
        $this->notifier->alert($address, 'New recovery codes', 'New recovery codes were created for your account. The old ones no longer work.');

        return $codes;
    }

    public function forgetTrustedBrowsers(string $address): void
    {
        $settings = $this->twoFactor->forOwnerOrNew($address);
        ++$settings->trustedVersion;
        $this->save($settings);
    }

    /**
     * For an administrator helping someone who lost everything. The mail
     * server keeps the protected password, which signing in still accepts.
     */
    public function reset(string $address): void
    {
        $settings = $this->twoFactor->forOwner($address);
        if (null === $settings) {
            return;
        }
        $settings->totpSecret = $settings->email = $settings->phone = $settings->preferred = null;
        $settings->recoveryCodes = [];
        ++$settings->trustedVersion;
        $this->save($settings);
        $this->notifier->alert($address, 'Two-step verification changed', 'An administrator turned off two-step verification for your account. Turn it on again in Settings › Security.');
    }

    /**
     * @param 'all'|'imap'|'smtp' $usage
     *
     * @return string the password, in groups, to show once
     */
    public function createAppPassword(string $address, string $name, string $usage): string
    {
        $secret = self::randomCode(20);
        $app = new AppPassword($address, $name, $usage);
        $this->agent->createAppPassword($address, $app->id, $usage, $secret, $this->mailKey->current());
        $this->appPasswords->save($app);
        $this->notifier->alert($address, 'New application password', 'An application password was created: {name}.', ['name' => $name]);

        return implode('-', str_split($secret, 4));
    }

    public function deleteAppPassword(AppPassword $app): void
    {
        $this->agent->deleteAppPassword($app->owner, $app->id);
        $this->appPasswords->remove($app);
    }

    private function save(TwoFactor $settings): void
    {
        $settings->updatedAt = new \DateTimeImmutable();
        $this->twoFactor->save($settings);
    }

    /**
     * @return list<string>
     */
    private function setRecoveryCodes(TwoFactor $settings): array
    {
        $codes = [];
        for ($i = 0; $i < self::RECOVERY_CODES; ++$i) {
            $codes[] = implode('-', str_split(self::randomCode(12), 4));
        }
        $settings->recoveryCodes = array_map(fn (string $code): string => $this->box->digest('recovery', $settings->owner."\0".MailUser::normalizeCode($code)), $codes);

        return $codes;
    }

    /** Letters and digits that cannot be mistaken for one another. */
    private static function randomCode(int $length): string
    {
        $alphabet = 'abcdefghjkmnpqrstuvwxyz23456789';
        $code = '';
        for ($i = 0; $i < $length; ++$i) {
            $code .= $alphabet[random_int(0, \strlen($alphabet) - 1)];
        }

        return $code;
    }
}
