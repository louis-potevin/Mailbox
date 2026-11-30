<?php

declare(strict_types=1);

namespace App\Api;

use App\Mail\Exception\MailServerUnavailable;
use App\Mail\Exception\MailSessionExpired;
use Psr\Log\LoggerInterface;
use Symfony\Component\EventDispatcher\Attribute\AsEventListener;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\HttpKernel\Event\ControllerEvent;
use Symfony\Component\HttpKernel\Event\ExceptionEvent;
use Symfony\Component\HttpKernel\Event\RequestEvent;
use Symfony\Component\HttpKernel\Event\ResponseEvent;
use Symfony\Component\HttpKernel\Exception\HttpExceptionInterface;
use Symfony\Component\HttpKernel\KernelEvents;

/**
 * What every API response shares: scopes, limits and their headers, errors
 * as problem documents, access from any web page (there are no cookies).
 */
final readonly class ApiListener
{
    private const int MAX_BODY = 36_000_000;
    private const string USAGE = '_api_usage';

    public function __construct(
        private ApiLimits $limits,
        private PublicUrl $url,
        private LoggerInterface $logger,
    ) {
    }

    /** Before the router and the firewall: browsers ask first, without a token. */
    #[AsEventListener(event: KernelEvents::REQUEST, priority: 40)]
    public function onPreflight(RequestEvent $event): void
    {
        $request = $event->getRequest();
        if ($event->isMainRequest() && $request->isMethod('OPTIONS') && str_starts_with($request->getPathInfo(), '/api/')) {
            $event->setResponse(new Response(status: 204, headers: [
                'Access-Control-Allow-Methods' => 'GET, POST, PATCH, DELETE',
                'Access-Control-Allow-Headers' => 'Authorization, Content-Type, Idempotency-Key',
                'Access-Control-Max-Age' => '86400',
            ]));
        }
    }

    #[AsEventListener(event: KernelEvents::REQUEST, priority: 5)]
    public function onRequest(RequestEvent $event): void
    {
        if ($event->isMainRequest() && self::isApi($event->getRequest()) && (int) $event->getRequest()->headers->get('Content-Length') > self::MAX_BODY) {
            throw new ApiProblem(413, 'too-large', 'A request is limited to 36 MB: 25 MB of attachments, in base64.');
        }
        $user = ApiUser::of($event->getRequest());
        if (!$event->isMainRequest() || null === $user) {
            return;
        }
        $usage = $this->limits->consume($user->token->owner);
        $event->getRequest()->attributes->set(self::USAGE, $usage);
        if (null !== $usage['retry']) {
            throw new ApiProblem(429, 'rate-limited', 'Too many requests. Wait before trying again.', ['Retry-After' => (string) $usage['retry']]);
        }
    }

    #[AsEventListener]
    public function onController(ControllerEvent $event): void
    {
        $required = $event->getAttributes(RequiresScope::class);
        if ([] === $required || !$event->isMainRequest()) {
            return;
        }
        $user = ApiUser::of($event->getRequest());
        foreach ($required as $attribute) {
            if (true !== $user?->can($attribute->scope)) {
                throw self::missingScope($attribute->scope, $this->url);
            }
        }
    }

    public static function missingScope(Scope $scope, PublicUrl $url): ApiProblem
    {
        return new ApiProblem(403, 'insufficient-scope', \sprintf('This token lacks the scope "%s".', $scope->value), [
            'WWW-Authenticate' => \sprintf('Bearer error="insufficient_scope", scope="%s", resource_metadata="%s/.well-known/oauth-protected-resource"', $scope->value, $url->base()),
        ]);
    }

    /** Before the one that sends browsers to the sign-in page. */
    #[AsEventListener(priority: 20)]
    public function onException(ExceptionEvent $event): void
    {
        $request = $event->getRequest();
        if (!self::isApi($request)) {
            return;
        }
        $e = $event->getThrowable();
        [$status, $type, $detail, $headers] = match (true) {
            $e instanceof ApiProblem => [$e->status, $e->type, $e->getMessage(), $e->headers],
            $e instanceof MailSessionExpired => [401, 'unauthorized', 'The mail server no longer accepts this token.', []],
            $e instanceof MailServerUnavailable => [503, 'unavailable', 'The mail server is unavailable.', ['Retry-After' => '30']],
            $e instanceof HttpExceptionInterface => [$e->getStatusCode(), match ($e->getStatusCode()) {
                404 => 'not-found', 405 => 'method-not-allowed', 413 => 'too-large', default => 'invalid',
            }, match ($e->getStatusCode()) {
                404 => 'Nothing here.', 405 => 'This method is not allowed here.', default => $e->getMessage() ?: 'The request is not valid.',
            }, $e->getHeaders()],
            default => [500, 'internal', 'Something went wrong on our side.', []],
        };
        if (500 === $status) {
            $this->logger->error('API: {error}', ['error' => $e->getMessage(), 'exception' => $e]);
        }
        $event->setResponse(new JsonResponse([
            'type' => $this->url->base().'/docs/api/errors#'.$type,
            'title' => Response::$statusTexts[$status] ?? 'Error',
            'status' => $status,
            'detail' => $detail,
        ], $status, ['Content-Type' => 'application/problem+json'] + $headers));
    }

    #[AsEventListener]
    public function onResponse(ResponseEvent $event): void
    {
        $request = $event->getRequest();
        if (!$event->isMainRequest() || !self::isApi($request)) {
            return;
        }
        $headers = $event->getResponse()->headers;
        $headers->set('X-Robots-Tag', 'noindex');
        if (str_starts_with($request->getPathInfo(), '/api/')) {
            $headers->set('Access-Control-Allow-Origin', '*');
            $headers->set('Access-Control-Expose-Headers', 'RateLimit, RateLimit-Policy, Retry-After, WWW-Authenticate, Link');
            $headers->set('Cross-Origin-Resource-Policy', 'cross-origin');
        }
        $headers->set('Content-Security-Policy', "default-src 'none'; frame-ancestors 'none'; sandbox");
        if (!$headers->has('Cache-Control') || str_contains((string) $headers->get('Cache-Control'), 'private')) {
            $headers->set('Cache-Control', 'no-store');
        }
        $usage = $request->attributes->get(self::USAGE);
        if (\is_array($usage)) {
            // draft-ietf-httpapi-ratelimit-headers-11
            $headers->set('RateLimit-Policy', (string) $usage['policy']);
            $headers->set('RateLimit', (string) $usage['left']);
        }
    }

    public static function isApi(Request $request): bool
    {
        return str_starts_with($request->getPathInfo(), '/api/') || '/mcp' === $request->getPathInfo();
    }
}
