<?php

declare(strict_types=1);

namespace App\Server;

use App\Repository\UserSettingsRepository;
use Psr\Log\LoggerInterface;
use Symfony\Component\HttpFoundation\RequestStack;
use Symfony\Contracts\Translation\TranslatorInterface;

/**
 * Tells the owner of an account what changed in its security, in their
 * mailbox. A failure to tell never prevents the change.
 */
final readonly class SecurityNotifier
{
    public function __construct(
        private ServiceMailer $mailer,
        private UserSettingsRepository $settings,
        private TranslatorInterface $translator,
        private RequestStack $requests,
        private LoggerInterface $logger,
    ) {
    }

    /**
     * News of the account, without the security advice.
     *
     * @param array<string, string|int> $parameters
     */
    public function notice(string $address, string $subject, string $text, array $parameters = []): void
    {
        if (!$this->mailer->isConfigured()) {
            return;
        }
        $language = $this->settings->forAddress($address)->language;
        $locale = 'auto' === $language ? null : $language;
        try {
            $this->mailer->send($address, $this->translator->trans($subject, $parameters, locale: $locale), $this->translator->trans($text, $parameters, locale: $locale));
        } catch (AgentException $e) {
            $this->logger->error('Notice not sent: {error}', ['error' => $e->getMessage()]);
        }
    }

    /**
     * @param array<string, string|int> $parameters
     */
    public function alert(string $address, string $subject, string $text, array $parameters = []): void
    {
        if (!$this->mailer->isConfigured()) {
            return;
        }
        $language = $this->settings->forAddress($address)->language;
        $locale = 'auto' === $language ? null : $language;
        $request = $this->requests->getCurrentRequest();
        $context = null === $request ? '' : "\n\n".$this->translator->trans("When: {date}\nFrom: {ip}, {browser}", [
            'date' => new \DateTimeImmutable()->format('Y-m-d H:i T'),
            'ip' => (string) $request->getClientIp(),
            'browser' => mb_substr(mb_scrub((string) $request->headers->get('User-Agent')), 0, 150),
        ], locale: $locale);
        $footer = "\n\n".$this->translator->trans('If it was not you, change your password in Settings › Security and sign out the other devices.', locale: $locale);
        try {
            $this->mailer->send(
                $address,
                $this->translator->trans($subject, $parameters, locale: $locale),
                $this->translator->trans($text, $parameters, locale: $locale).$context.$footer,
            );
        } catch (AgentException $e) {
            $this->logger->error('Security alert not sent: {error}', ['error' => $e->getMessage()]);
        }
    }
}
