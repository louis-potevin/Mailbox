<?php

declare(strict_types=1);

namespace App\Security\Passkey;

use App\Api\PublicUrl;
use App\Entity\Passkey;
use App\Repository\PasskeyRepository;
use App\Security\SecretBox;
use App\Server\MailServerAgent;
use Cose\Algorithm\Manager;
use Cose\Algorithm\Signature\ECDSA\ES256;
use Cose\Algorithm\Signature\EdDSA\Ed25519;
use Cose\Algorithm\Signature\RSA\RS256;
use Psr\Log\LoggerInterface;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\Serializer\SerializerInterface;
use Webauthn\AttestationStatement\AttestationStatementSupportManager;
use Webauthn\AuthenticatorAssertionResponse;
use Webauthn\AuthenticatorAssertionResponseValidator;
use Webauthn\AuthenticatorAttestationResponse;
use Webauthn\AuthenticatorAttestationResponseValidator;
use Webauthn\AuthenticatorSelectionCriteria;
use Webauthn\CeremonyStep\CeremonyStepManagerFactory;
use Webauthn\CredentialRecord;
use Webauthn\Denormalizer\WebauthnSerializerFactory;
use Webauthn\PublicKeyCredential;
use Webauthn\PublicKeyCredentialCreationOptions;
use Webauthn\PublicKeyCredentialParameters;
use Webauthn\PublicKeyCredentialRequestOptions;
use Webauthn\PublicKeyCredentialRpEntity;
use Webauthn\PublicKeyCredentialUserEntity;

/**
 * Passkeys: sign in with the device, without a password.
 *
 * Messages are encrypted for their owner, so proving who one is would not be
 * enough to read them. The passkey also gives a secret, always the same for
 * it (the "prf" extension), that unlocks the keys of the account. The server
 * keeps neither this secret nor anything that opens the keys without it.
 */
final class Passkeys
{
    /** What the device turns into its secret. Changing it would lose every passkey. */
    public const string SALT = 'mailbox passkey v1';
    public const int MAX = 20;
    private const string SESSION = 'mailbox.passkey';
    private const int LIFETIME = 300;
    private ?SerializerInterface $serializer = null;

    public function __construct(
        private readonly PasskeyRepository $passkeys,
        private readonly PublicUrl $url,
        private readonly SecretBox $box,
        private readonly MailServerAgent $agent,
        private readonly LoggerInterface $logger,
    ) {
    }

    /** Only with the encryption of this server: its keys are what passkeys open. */
    public function isAvailable(): bool
    {
        return $this->agent->isConfigured();
    }

    /** Browsers refuse passkeys for an address written in numbers. */
    public function isPossibleHere(): bool
    {
        return false === filter_var(trim($this->host(), '[]'), \FILTER_VALIDATE_IP);
    }

    /**
     * @return array<string, mixed> what the browser needs to create one
     */
    public function creation(Request $request, string $owner): array
    {
        $existing = $this->passkeys->forOwner($owner);
        $handle = [] !== $existing ? $existing[0]->handle : bin2hex(random_bytes(16));
        $challenge = $this->challenge($request, 'create', ['handle' => $handle]);

        return [
            'challenge' => self::encode($challenge),
            'rp' => ['id' => $this->host(), 'name' => $this->host()],
            'user' => ['id' => self::encode($handle), 'name' => $owner, 'displayName' => $owner],
            'algorithms' => self::ALGORITHMS,
            'exclude' => array_map(fn (Passkey $p): string => self::encode($this->record($p)->publicKeyCredentialId), $existing),
            'salt' => self::encode(hash('sha256', self::SALT, true)),
        ];
    }

    /**
     * @return array<string, mixed> what the browser needs to use one
     */
    public function request(Request $request, ?string $owner = null): array
    {
        return [
            'challenge' => self::encode($this->challenge($request, 'use')),
            'rpId' => $this->host(),
            'allow' => null === $owner ? [] : array_map(fn (Passkey $p): string => self::encode($this->record($p)->publicKeyCredentialId), $this->passkeys->forOwner($owner)),
            'salt' => self::encode(hash('sha256', self::SALT, true)),
        ];
    }

    /**
     * @param array<string, string|null> $secrets keys of the account
     */
    public function register(Request $request, string $owner, string $name, string $credential, #[\SensitiveParameter] string $prf, #[\SensitiveParameter] array $secrets): Passkey
    {
        $pending = $this->pending($request, 'create');
        $secret = self::secret($prf);
        if (\count($this->passkeys->forOwner($owner)) >= self::MAX) {
            throw new PasskeyException('You have too many passkeys: remove one first.');
        }
        try {
            $parsed = $this->serializer()->deserialize($credential, PublicKeyCredential::class, 'json');
            if (!$parsed->response instanceof AuthenticatorAttestationResponse) {
                throw new PasskeyException('This passkey was refused.');
            }
            $record = AuthenticatorAttestationResponseValidator::create($this->ceremonies()->creationCeremony())->check($parsed->response, PublicKeyCredentialCreationOptions::create(
                PublicKeyCredentialRpEntity::create($this->host(), $this->host()),
                PublicKeyCredentialUserEntity::create($owner, (string) $pending['handle'], $owner),
                (string) $pending['challenge'],
                array_map(static fn (int $a): PublicKeyCredentialParameters => PublicKeyCredentialParameters::createPk($a), self::ALGORITHMS),
                AuthenticatorSelectionCriteria::create(null, AuthenticatorSelectionCriteria::USER_VERIFICATION_REQUIREMENT_REQUIRED, AuthenticatorSelectionCriteria::RESIDENT_KEY_REQUIREMENT_REQUIRED),
                PublicKeyCredentialCreationOptions::ATTESTATION_CONVEYANCE_PREFERENCE_NONE,
            ), $this->host());
        } catch (PasskeyException $e) {
            throw $e;
        } catch (\Throwable $e) {
            $this->logger->notice('Passkey refused: {error}', ['error' => $e->getMessage(), 'exception' => $e]);
            throw new PasskeyException('This passkey was refused.', 0, $e);
        }
        if (null !== $this->passkeys->byCredential($record->publicKeyCredentialId)) {
            throw new PasskeyException('This passkey is already known.');
        }
        $passkey = new Passkey($owner, $record->publicKeyCredentialId, (string) $pending['handle'], $name, $this->serializer()->serialize($record, 'json'), '');
        $passkey->sealed = $this->box->sealWith('passkey:'.$passkey->id, $secret, (string) json_encode($secrets));
        $this->passkeys->save($passkey);

        return $passkey;
    }

    /**
     * @return array{Passkey, array<string, string|null>} the passkey, and the keys it opens
     */
    public function check(Request $request, string $credential, #[\SensitiveParameter] string $prf): array
    {
        $pending = $this->pending($request, 'use');
        try {
            $parsed = $this->serializer()->deserialize($credential, PublicKeyCredential::class, 'json');
            $passkey = $this->passkeys->byCredential($parsed->rawId) ?? throw new PasskeyException('This passkey is not known here: it may have been removed.');
            if (!$parsed->response instanceof AuthenticatorAssertionResponse) {
                throw new PasskeyException('This passkey was refused.');
            }
            $record = AuthenticatorAssertionResponseValidator::create($this->ceremonies()->requestCeremony())->check(
                $this->record($passkey),
                $parsed->response,
                PublicKeyCredentialRequestOptions::create((string) $pending['challenge'], $this->host(), [], PublicKeyCredentialRequestOptions::USER_VERIFICATION_REQUIREMENT_REQUIRED),
                $this->host(),
                $parsed->response->userHandle ?? $passkey->handle,
            );
        } catch (PasskeyException $e) {
            throw $e;
        } catch (\Throwable $e) {
            $this->logger->notice('Passkey refused: {error}', ['error' => $e->getMessage(), 'exception' => $e]);
            throw new PasskeyException('This passkey was refused.', 0, $e);
        }
        $secrets = json_decode((string) $this->box->openWith('passkey:'.$passkey->id, self::secret($prf), $passkey->sealed), true);
        if (!\is_array($secrets)) {
            throw new PasskeyException('This passkey cannot open your messages any more: sign in with your password and create it again.');
        }
        $passkey->record = $this->serializer()->serialize($record, 'json');
        $passkey->usedAt = new \DateTimeImmutable();
        $this->passkeys->save($passkey);

        return [$passkey, array_map(static fn (mixed $v): ?string => \is_string($v) ? $v : null, $secrets)];
    }

    /** Ed25519, ECDSA P-256, RSA. */
    private const array ALGORITHMS = [-8, -7, -257];

    /** The keys changed: what passkeys open is of no use. */
    public function forgetAll(string $owner): void
    {
        foreach ($this->passkeys->forOwner($owner) as $passkey) {
            $this->passkeys->remove($passkey);
        }
    }

    private function host(): string
    {
        return (string) parse_url($this->url->base(), \PHP_URL_HOST);
    }

    private function ceremonies(): CeremonyStepManagerFactory
    {
        $factory = new CeremonyStepManagerFactory();
        $factory->setAllowedOrigins([$this->url->base()]);
        $factory->setAlgorithmManager(Manager::create()->add(Ed25519::create(), ES256::create(), RS256::create()));

        return $factory;
    }

    private function serializer(): SerializerInterface
    {
        return $this->serializer ??= new WebauthnSerializerFactory(new AttestationStatementSupportManager())->create();
    }

    private function record(Passkey $passkey): CredentialRecord
    {
        return $this->serializer()->deserialize($passkey->record, CredentialRecord::class, 'json');
    }

    /**
     * @param array<string, string> $more
     */
    private function challenge(Request $request, string $purpose, array $more = []): string
    {
        $challenge = random_bytes(32);
        $request->getSession()->set(self::SESSION, $more + ['purpose' => $purpose, 'challenge' => base64_encode($challenge), 'at' => time()]);

        return $challenge;
    }

    /**
     * @return array<string, mixed> used once
     */
    private function pending(Request $request, string $purpose): array
    {
        $pending = $request->getSession()->remove(self::SESSION);
        if (!\is_array($pending) || $purpose !== ($pending['purpose'] ?? null) || time() - (int) ($pending['at'] ?? 0) > self::LIFETIME) {
            throw new PasskeyException('This took too long. Try again.');
        }

        return ['challenge' => (string) base64_decode((string) $pending['challenge'], true)] + $pending;
    }

    private static function secret(#[\SensitiveParameter] string $prf): string
    {
        $secret = base64_decode(strtr($prf, '-_', '+/'), true);
        if (false === $secret || 32 !== \strlen($secret)) {
            throw new PasskeyException('This device cannot open encrypted messages with a passkey. Try another browser, or a phone.');
        }

        return hash_hkdf('sha256', $secret, 32, 'mailbox-passkey');
    }

    private static function encode(string $bytes): string
    {
        return rtrim(strtr(base64_encode($bytes), '+/', '-_'), '=');
    }
}
