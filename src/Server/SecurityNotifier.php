<?php

declare(strict_types=1);

namespace App\Server;

use App\Entity\WebSession;
use App\Repository\UserSettingsRepository;
use Psr\Log\LoggerInterface;
use Symfony\Component\DependencyInjection\Attribute\Autowire;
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
        #[Autowire(env: 'MAILBOX_TIMEZONE')] private string $timezone,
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
            $this->mailer->send($address, $this->translator->trans($subject, self::for($subject, $parameters), locale: $locale), $this->translator->trans($text, self::for($text, $parameters), locale: $locale));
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
            'date' => (string) new \IntlDateFormatter($locale ?? $this->translator->getLocale(), \IntlDateFormatter::LONG, \IntlDateFormatter::SHORT, $this->timezone)->format(new \DateTimeImmutable()),
            'ip' => (string) $request->getClientIp(),
            'browser' => $this->translator->trans(WebSession::describe(mb_scrub((string) $request->headers->get('User-Agent'))), locale: $locale),
        ], locale: $locale);
        // Names of methods and devices are words of the interface.
        $parameters = array_map(fn (string|int $v): string|int => \is_string($v) ? $this->translator->trans($v, locale: $locale) : $v, $parameters);
        $footer = "\n\n".$this->translator->trans('If it was not you, change your password in Settings › Security and sign out the other devices.', locale: $locale);
        try {
            $this->mailer->send(
                $address,
                $this->translator->trans($subject, self::for($subject, $parameters), locale: $locale),
                $this->translator->trans($text, self::for($text, $parameters), locale: $locale).$context.$footer,
            );
        } catch (AgentException $e) {
            $this->logger->error('Security alert not sent: {error}', ['error' => $e->getMessage()]);
        }
    }

    /**
     * The values a sentence asks for. A sentence without placeholders gets
     * none: outside the ICU catalogue they would replace its plain words
     * ("New address" becoming "New bob@…").
     *
     * @param array<string, string|int> $parameters
     *
     * @return array<string, string|int>
     */
    private static function for(string $sentence, array $parameters): array
    {
        return array_filter($parameters, static fn (string $name): bool => str_contains($sentence, '{'.$name.'}') || str_contains($sentence, '{'.$name.','), \ARRAY_FILTER_USE_KEY);
    }
}
