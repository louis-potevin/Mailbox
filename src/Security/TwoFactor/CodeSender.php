<?php

declare(strict_types=1);

namespace App\Security\TwoFactor;

use App\Repository\InstanceSettingsRepository;
use App\Server\AgentException;
use App\Server\ServiceMailer;
use Psr\Log\LoggerInterface;
use Symfony\Component\DependencyInjection\Attribute\Autowire;
use Symfony\Component\DependencyInjection\Attribute\Target;
use Symfony\Component\Notifier\Exception\TransportExceptionInterface;
use Symfony\Component\Notifier\Message\SmsMessage;
use Symfony\Component\Notifier\TexterInterface;
use Symfony\Component\RateLimiter\RateLimiterFactoryInterface;
use Symfony\Contracts\Translation\TranslatorInterface;

/**
 * Sends verification codes. Few per account and per destination: text
 * messages cost money, and nobody should be flooded with codes.
 */
final readonly class CodeSender
{
    public function __construct(
        private OneTimeCodes $codes,
        private ServiceMailer $mailer,
        private TexterInterface $texter,
        private InstanceSettingsRepository $instance,
        private TranslatorInterface $translator,
        private LoggerInterface $logger,
        #[Target('two_factor_send')] private RateLimiterFactoryInterface $perAccount,
        #[Target('two_factor_destination')] private RateLimiterFactoryInterface $perDestination,
        #[Autowire(env: 'SMS_DSN')] private string $smsDsn,
    ) {
    }

    public function canText(): bool
    {
        return '' !== $this->smsDsn && !str_starts_with($this->smsDsn, 'null:');
    }

    public function canMail(): bool
    {
        return $this->mailer->isConfigured();
    }

    /**
     * @param string $channel "email" or "sms"
     *
     * @throws \InvalidArgumentException with a message for the user
     */
    public function send(string $channel, string $purpose, string $owner, string $destination): void
    {
        if (!$this->perAccount->create($owner)->consume()->isAccepted() || !$this->perDestination->create($channel.$destination)->consume()->isAccepted()) {
            throw new \InvalidArgumentException('Too many codes were sent. Try again later.');
        }
        $code = $this->codes->create(self::subject($channel, $purpose, $owner, $destination));
        $name = $this->instance->current()->name;
        try {
            if ('sms' === $channel) {
                $text = $this->translator->trans('{code} is your {name} code. Never share it.', ['code' => $code, 'name' => $name]);
                $this->texter->send(new SmsMessage($destination, $text));
                // Development only: the fake transport does not log the text.
                if (str_starts_with($this->smsDsn, 'fakesms')) {
                    $this->logger->notice('Fake SMS: '.$text);
                }
            } else {
                $this->mailer->send(
                    $destination,
                    $this->translator->trans('{code} is your {name} code', ['code' => $code, 'name' => $name]),
                    $this->translator->trans("Your verification code for {address}:\n\n{code}\n\nIt works for 10 minutes. Never share it: nobody from {name} will ask for it.\nIf you did not try to sign in, someone knows your password: change it now.", ['address' => $owner, 'code' => $code, 'name' => $name]),
                );
            }
        } catch (TransportExceptionInterface|AgentException $e) {
            $this->logger->error('Verification code not sent: {error}', ['error' => $e->getMessage(), 'channel' => $channel]);
            throw new \InvalidArgumentException('The code could not be sent. Try another method.', 0, $e);
        }
    }

    public function verify(string $channel, string $purpose, string $owner, string $destination, #[\SensitiveParameter] string $code): bool
    {
        return $this->codes->verify(self::subject($channel, $purpose, $owner, $destination), $code);
    }

    private static function subject(string $channel, string $purpose, string $owner, string $destination): string
    {
        return implode(':', [$purpose, $channel, $owner, $destination]);
    }
}
