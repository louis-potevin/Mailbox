<?php

declare(strict_types=1);

namespace App\Navigation;

use App\Http\LocalUrl;
use Symfony\Component\EventDispatcher\Attribute\AsEventListener;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\RequestStack;
use Symfony\Component\HttpKernel\Event\RequestEvent;
use Symfony\Component\HttpKernel\KernelEvents;

/**
 * Where "back" leads: to the part of the application one came from, at the
 * page one left. From the administration opened in the settings, back to the
 * settings; then, from there, back to the mail.
 */
final readonly class Trail
{
    private const string KEY = 'mailbox.trail';

    /** @var array<string, string> part => beginning of its routes */
    private const array PARTS = [
        'admin' => '/^app_admin/',
        'settings' => '/^app_(settings|security_setup|plan_end|transfer_new|news|pricing)/',
        'contacts' => '/^app_contacts$/',
        'help' => '/^app_(help|docs|legal|root|home)/',
        'mail' => '/^app_(folder|message|starred|label|search|cleanup|compose|scheduled)$/',
    ];

    private const array LABELS = ['admin' => 'Back to administration', 'settings' => 'Back to settings', 'contacts' => 'Back to contacts', 'mail' => 'Back to mail', 'help' => 'Back to help'];

    public function __construct(private RequestStack $requests)
    {
    }

    #[AsEventListener(event: KernelEvents::REQUEST, priority: 1)]
    public function onRequest(RequestEvent $event): void
    {
        $request = $event->getRequest();
        $part = self::part($request->attributes->getString('_route'));
        // Pages one sees: not frames, streams, nor what scripts ask for.
        if (!$event->isMainRequest() || null === $part || !$request->isMethod('GET') || !$request->hasPreviousSession() || $request->headers->has('Turbo-Frame') || !str_contains((string) $request->headers->get('Accept'), 'text/html')) {
            return;
        }
        $session = $request->getSession();
        $trail = $session->get(self::KEY);
        $trail = \is_array($trail) ? $trail : ['parts' => [], 'from' => []];
        $came = self::cameFrom($request);
        if (null !== $came && $came[0] !== $part) {
            [$from, $url] = $came;
            $trail['parts'][$from] = $url;
            // Going back is not coming from.
            if (!self::leadsTo($trail['from'], $from, $part)) {
                $trail['from'][$part] = $from;
            }
        }
        $trail['parts'][$part] = $request->getRequestUri();
        $session->set(self::KEY, $trail);
    }

    /**
     * @return array{url: string|null, label: string} url is null for the mail, where one starts
     */
    public function back(?string $part = null): array
    {
        $request = $this->requests->getMainRequest();
        $part ??= null === $request ? null : self::part($request->attributes->getString('_route'));
        $trail = null !== $request && $request->hasPreviousSession() ? $request->getSession()->get(self::KEY) : null;
        $from = \is_array($trail) && null !== $part ? ($trail['from'][$part] ?? null) : null;
        $url = null !== $from ? LocalUrl::check((string) ($trail['parts'][$from] ?? '')) : null;

        return null === $url ? ['url' => \is_array($trail) && isset($trail['parts']['mail']) ? LocalUrl::check((string) $trail['parts']['mail']) : null, 'label' => self::LABELS['mail']] : ['url' => $url, 'label' => self::LABELS[$from] ?? self::LABELS['mail']];
    }

    /** The part one came from, if any. */
    public function from(): ?string
    {
        $request = $this->requests->getMainRequest();
        $part = null === $request ? null : self::part($request->attributes->getString('_route'));
        $trail = null !== $request && $request->hasPreviousSession() ? $request->getSession()->get(self::KEY) : null;

        return \is_array($trail) && null !== $part ? ($trail['from'][$part] ?? null) : null;
    }

    /** Whether one came from outside the mail. */
    public function cameFromElsewhere(): bool
    {
        return self::LABELS['mail'] !== $this->back()['label'];
    }

    private static function part(string $route): ?string
    {
        foreach (self::PARTS as $part => $pattern) {
            if (1 === preg_match($pattern, $route)) {
                return $part;
            }
        }

        return null;
    }

    /**
     * @return array{string, string}|null part and address of the page before
     */
    private static function cameFrom(Request $request): ?array
    {
        $referer = (string) $request->headers->get('Referer');
        $base = $request->getSchemeAndHttpHost();
        if (!str_starts_with($referer, $base.'/')) {
            return null;
        }
        $url = substr($referer, \strlen($base));
        $path = (string) preg_replace('#^/s/[0-9a-f]{16}(?=/)#', '', (string) parse_url($url, \PHP_URL_PATH));
        $part = match (true) {
            str_starts_with($path, '/admin') => 'admin',
            1 === preg_match('#^/(settings|((en|fr)/)?(news|pricing))(/|$)#', $path) => 'settings',
            str_starts_with($path, '/contacts') => 'contacts',
            1 === preg_match('#^/(en/|fr/)?(docs|legal)#', $path) => 'help',
            1 === preg_match('#^/(folder|message|starred|label|search|cleanup|scheduled)#', $path) => 'mail',
            default => null,
        };

        return null === $part ? null : [$part, $url];
    }

    /**
     * @param array<string, string> $from
     */
    private static function leadsTo(array $from, string $start, string $goal): bool
    {
        for ($i = 0, $at = $start; $i < 6 && isset($from[$at]); ++$i) {
            $at = $from[$at];
            if ($at === $goal) {
                return true;
            }
        }

        return false;
    }
}
