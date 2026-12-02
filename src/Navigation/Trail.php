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
 * page one left. The parts crossed are a stack: opening one adds it, going
 * back to one drops those above. The mail and the home page start it again.
 */
final readonly class Trail
{
    private const string KEY = 'mailbox.trail';

    /** @var array<string, array{string, string}> part => its routes, its addresses */
    private const array PARTS = [
        'home' => ['/^app_(root|home)$/', '#^/([a-z]{2})?$#'],
        'admin' => ['/^app_admin/', '#^/admin(/|$)#'],
        'settings' => ['/^app_(settings|security_setup|plan_end|transfer_new|news|pricing)/', '#^/(settings|([a-z]{2}/)?(news|pricing))(/|$)#'],
        'contacts' => ['/^app_contacts$/', '#^/contacts$#'],
        'help' => ['/^app_(help|docs|legal)/', '#^/([a-z]{2}/)?(docs|legal)(/|$)#'],
        'mail' => ['/^app_(folder|message|starred|label|search|cleanup|compose|scheduled)$/', '#^/(folder|message|starred|label|search|cleanup|compose|scheduled)(/|$)#'],
    ];
    private const array ROOTS = ['mail', 'home'];
    private const array LABELS = ['home' => 'Back to home', 'admin' => 'Back to administration', 'settings' => 'Back to settings', 'contacts' => 'Back to contacts', 'mail' => 'Back to mail', 'help' => 'Back to help'];

    public function __construct(private RequestStack $requests)
    {
    }

    #[AsEventListener(event: KernelEvents::REQUEST, priority: 1)]
    public function onRequest(RequestEvent $event): void
    {
        $request = $event->getRequest();
        $part = self::partOfRoute($request);
        // Pages one sees: not frames, streams, nor what scripts ask for.
        if (!$event->isMainRequest() || null === $part || !$request->isMethod('GET') || !$request->hasPreviousSession() || $request->headers->has('Turbo-Frame') || !str_contains((string) $request->headers->get('Accept'), 'text/html')) {
            return;
        }
        $stack = $this->stack($request);
        $referer = self::referer($request);
        $top = array_key_last($stack);
        if (null === $referer) {
            // An address typed, or a page opened again: the former way is not this one's.
            if ($top !== $part) {
                $stack = [];
            }
        } else {
            $from = self::partOfPath($referer);
            if (null !== $from) {
                // From another tab, the way may be another one.
                $stack = isset($stack[$from]) ? self::downTo($stack, $from) : [];
                $stack[$from] = $referer;
            }
        }
        $stack = \in_array($part, self::ROOTS, true) ? [] : (isset($stack[$part]) ? self::downTo($stack, $part) : $stack);
        $stack[$part] = $request->getRequestUri();
        $request->getSession()->set(self::KEY, $stack);
    }

    /**
     * @return array{url: string|null, label: string} url is null for the mail, where one starts
     */
    public function back(?string $part = null): array
    {
        $from = $this->from($part);
        $request = $this->requests->getMainRequest();
        $url = null === $from || null === $request ? null : LocalUrl::check($this->stack($request)[$from]);

        return ['url' => $url, 'label' => self::LABELS[null === $url ? 'mail' : $from]];
    }

    /** The part one came from, if any. */
    public function from(?string $part = null): ?string
    {
        $request = $this->requests->getMainRequest();
        if (null === $request) {
            return null;
        }
        $parts = array_keys($this->stack($request));
        $at = array_search($part ?? self::partOfRoute($request), $parts, true);

        return false === $at || 0 === $at ? null : $parts[$at - 1];
    }

    /** Whether one came from outside the mail. */
    public function cameFromElsewhere(): bool
    {
        return !\in_array($this->from(), [null, 'mail'], true);
    }

    /**
     * @return array<string, string> part => last page seen there, the first one left first
     */
    private function stack(Request $request): array
    {
        $stack = $request->hasPreviousSession() ? $request->getSession()->get(self::KEY) : null;

        return \is_array($stack) ? array_filter($stack, static fn (mixed $url, mixed $part): bool => \is_string($url) && isset(self::PARTS[$part]), \ARRAY_FILTER_USE_BOTH) : [];
    }

    /**
     * @param array<string, string> $stack
     *
     * @return array<string, string>
     */
    private static function downTo(array $stack, string $part): array
    {
        return \array_slice($stack, 0, (int) array_search($part, array_keys($stack), true) + 1, true);
    }

    private static function partOfRoute(Request $request): ?string
    {
        $route = $request->attributes->getString('_route');

        return array_find_key(self::PARTS, static fn (array $p): bool => 1 === preg_match($p[0], $route));
    }

    private static function partOfPath(string $url): ?string
    {
        $path = (string) preg_replace('#^/s/[0-9a-f]{16}(?=/)#', '', (string) parse_url($url, \PHP_URL_PATH));

        return array_find_key(self::PARTS, static fn (array $p): bool => 1 === preg_match($p[1], $path));
    }

    /** The page of this site one comes from. */
    private static function referer(Request $request): ?string
    {
        $referer = (string) $request->headers->get('Referer');
        $base = $request->getSchemeAndHttpHost();

        return str_starts_with($referer, $base.'/') ? substr($referer, \strlen($base)) : null;
    }
}
