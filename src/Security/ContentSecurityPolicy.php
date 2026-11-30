<?php

declare(strict_types=1);

namespace App\Security;

use Symfony\Component\EventDispatcher\Attribute\AsEventListener;
use Symfony\Component\HttpFoundation\RequestStack;
use Symfony\Component\HttpKernel\Event\ResponseEvent;
use Symfony\Component\HttpKernel\KernelEvents;

/**
 * Security headers of every response.
 *
 * The policy allows only this origin's files; the one inline script (the
 * import map) carries a nonce. Responses with their own, stricter policy
 * (message bodies, attachments) keep it.
 */
final readonly class ContentSecurityPolicy
{
    /** Request attribute: one more place a form may lead to. */
    public const string FORM_ACTION = '_csp_form_action';
    private const string NONCE = '_csp_nonce';

    public function __construct(private RequestStack $requests)
    {
    }

    /** The nonce of the current response. */
    public function nonce(): string
    {
        $request = $this->requests->getMainRequest() ?? throw new \LogicException('No request.');
        if (!$request->attributes->has(self::NONCE)) {
            $request->attributes->set(self::NONCE, base64_encode(random_bytes(18)));
        }

        return $request->attributes->getString(self::NONCE);
    }

    #[AsEventListener(event: KernelEvents::RESPONSE, priority: -10)]
    public function onResponse(ResponseEvent $event): void
    {
        // The debug toolbar and profiler need inline scripts of their own.
        if (!$event->isMainRequest() || str_starts_with($event->getRequest()->getPathInfo(), '/_')) {
            return;
        }
        $headers = $event->getResponse()->headers;
        $nonce = $this->nonce();
        $form = $event->getRequest()->attributes->getString(self::FORM_ACTION);
        $defaults = [
            'Content-Security-Policy' => implode('; ', [
                "default-src 'none'",
                "script-src 'self' 'nonce-{$nonce}'",
                "style-src 'self' 'nonce-{$nonce}'",
                "img-src 'self' data: blob:",
                "font-src 'self'",
                "connect-src 'self'",
                "frame-src 'self'",
                "manifest-src 'self'",
                "worker-src 'self'",
                "form-action 'self'".('' === $form ? '' : ' '.$form),
                "base-uri 'none'",
                "frame-ancestors 'none'",
            ]),
            'X-Content-Type-Options' => 'nosniff',
            'Referrer-Policy' => 'same-origin',
            'Cross-Origin-Opener-Policy' => 'same-origin',
            'Cross-Origin-Resource-Policy' => 'same-origin',
            'Permissions-Policy' => 'camera=(), microphone=(), geolocation=(), payment=(), usb=(), browsing-topics=()',
        ];
        if ($event->getRequest()->isSecure()) {
            $defaults['Strict-Transport-Security'] = 'max-age=31536000; includeSubDomains';
        }
        foreach ($defaults as $name => $value) {
            if (!$headers->has($name)) {
                $headers->set($name, $value);
            }
        }
    }
}
