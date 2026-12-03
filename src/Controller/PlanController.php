<?php

declare(strict_types=1);

namespace App\Controller;

use App\Billing\Billing;
use App\Billing\Plans;
use App\Billing\PlanVersions;
use App\Billing\Stripe;
use App\Billing\StripeException;
use App\Http\Input;
use App\Locale\Locales;
use App\Repository\AdventClaimRepository;
use App\Repository\InstanceSettingsRepository;
use App\Repository\PlanRepository;
use App\Security\ContentSecurityPolicy;
use App\Security\MailUser;
use App\Security\RequiresSudo;
use App\Server\AgentException;
use App\Server\ServiceMailer;
use Psr\Log\LoggerInterface;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\DependencyInjection\Attribute\Autowire;
use Symfony\Component\DependencyInjection\Attribute\Target;
use Symfony\Component\HttpFoundation\RedirectResponse;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\HttpKernel\Exception\BadRequestHttpException;
use Symfony\Component\HttpKernel\Exception\NotFoundHttpException;
use Symfony\Component\RateLimiter\RateLimiterFactoryInterface;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Security\Http\Attribute\CurrentUser;
use Symfony\Component\Security\Http\Attribute\IsCsrfTokenValid;

/** Plans: choosing, paying, cancelling. */
final class PlanController extends AbstractController
{
    public function __construct(
        private readonly Billing $billing,
        private readonly Plans $plans,
        private readonly PlanRepository $offers,
        private readonly Stripe $stripe,
        #[Autowire(param: 'mailbox.domain')] private readonly string $domain,
        private readonly AdventClaimRepository $claims,
    ) {
    }

    #[Route('/settings/plan', name: 'app_settings_plan', methods: ['GET'])]
    public function index(Request $request, #[CurrentUser] MailUser $user): Response
    {
        $request->attributes->set(ContentSecurityPolicy::FORM_ACTION, 'https://checkout.stripe.com https://billing.stripe.com');

        return $this->render('settings/plan.html.twig', [
            'section' => 'plan',
            'enabled' => $this->plans->enabled(),
            'plan' => $this->plans->of($user->getAddress()),
            'trial' => $this->claims->trialClaim($user->getAddress(), new \DateTimeImmutable()),
            'subscription' => $this->billing->subscription($user->getAddress()),
            'offers' => $this->offers->offered(),
            'payable' => $this->billing->isAvailable(),
            'test' => $this->stripe->isTest(),
            'interval' => 'month' === $request->query->getString('interval') ? 'month' : 'year',
            'wanted' => Input::int($request->query, 'plan'),
            'paid' => $request->query->getBoolean('paid'),
        ]);
    }

    /**
     * The plan as it is now, for an account that kept an earlier version:
     * every change side by side, then boxes to tick. The server checks the
     * boxes and the terms again (see PlanVersions::update).
     */
    #[Route('/settings/plan/update', name: 'app_plan_update', methods: ['GET', 'POST'])]
    #[RequiresSudo]
    public function update(Request $request, #[CurrentUser] MailUser $user, PlanVersions $versions): Response
    {
        $request->attributes->set(ContentSecurityPolicy::FORM_ACTION, 'https://invoice.stripe.com');
        $error = null;
        if ($request->isMethod('POST')) {
            $p = $request->getPayload();
            if (!$this->isCsrfTokenValid('settings', $p->getString('_token'))) {
                throw new BadRequestHttpException('Invalid CSRF token.');
            }
            $confirmed = array_values(array_filter($p->all('confirm'), is_string(...)));
            try {
                $page = $versions->update($user->getAddress(), $p->getString('terms'), $confirmed);
                if (null !== $page) {
                    return new RedirectResponse($page, Response::HTTP_SEE_OTHER);
                }
                $this->addFlash('saved', 'Your plan is up to date.');

                return $this->redirectToRoute('app_settings_plan', status: Response::HTTP_SEE_OTHER);
            } catch (\InvalidArgumentException|StripeException $e) {
                $error = $e->getMessage();
            }
        }
        $offer = $versions->offer($user->getAddress());
        if (null === $offer) {
            $this->addFlash('done', 'Your plan is already up to date.');

            return $this->redirectToRoute('app_settings_plan');
        }

        return $this->render('settings/plan_update.html.twig', ['section' => 'plan', 'offer' => $offer, 'required' => PlanVersions::required($offer), 'error' => $error, 'test' => $this->stripe->isTest()], new Response(status: null === $error ? 200 : 422));
    }

    #[Route('/settings/plan/checkout', name: 'app_plan_checkout', methods: ['POST'])]
    #[IsCsrfTokenValid('settings')]
    public function checkout(Request $request, #[CurrentUser] MailUser $user): RedirectResponse
    {
        $p = $request->getPayload();
        $plan = $this->offers->find(Input::int($p, 'plan')) ?? throw new NotFoundHttpException();
        try {
            if (!$p->getBoolean('terms')) {
                throw new StripeException('Accept the terms of sale to continue.');
            }

            return new RedirectResponse($this->billing->checkout($user->getAddress(), $plan, $p->getString('interval'), $request->getLocale()), Response::HTTP_SEE_OTHER);
        } catch (StripeException $e) {
            $this->addFlash('error', $e->getMessage());

            return $this->back();
        }
    }

    #[Route('/settings/plan/portal', name: 'app_plan_portal', methods: ['POST'])]
    #[IsCsrfTokenValid('settings')]
    public function portal(#[CurrentUser] MailUser $user): RedirectResponse
    {
        try {
            return new RedirectResponse($this->billing->portal($user->getAddress()), Response::HTTP_SEE_OTHER);
        } catch (StripeException $e) {
            $this->addFlash('error', $e->getMessage());

            return $this->back();
        }
    }

    /** The summary before the last click; "cancel" or "withdraw". */
    #[Route('/settings/plan/{do}', name: 'app_plan_end', requirements: ['do' => 'cancel|withdraw'], methods: ['GET'])]
    public function end(string $do, #[CurrentUser] MailUser $user): Response
    {
        $subscription = $this->billing->subscription($user->getAddress());
        if (true !== $subscription?->isPaid() || !$subscription->isInForce() || ('withdraw' === $do && !$subscription->canWithdraw())) {
            $this->addFlash('saved', 'withdraw' === $do && true === $subscription?->isPaid() ? 'The 14 days to withdraw are over. You can cancel instead.' : 'You pay for no subscription: there is nothing to end.');

            return $this->redirectToRoute('app_settings_plan');
        }

        return $this->render('settings/plan_end.html.twig', ['section' => 'plan', 'do' => $do, 'subscription' => $subscription]);
    }

    #[Route('/settings/plan/{do}', name: 'app_plan_do', requirements: ['do' => 'cancel|withdraw|resume'], methods: ['POST'])]
    #[IsCsrfTokenValid('settings')]
    public function act(string $do, #[CurrentUser] MailUser $user): RedirectResponse
    {
        try {
            match ($do) {
                'cancel' => $this->billing->cancel($user->getAddress()),
                'withdraw' => $this->billing->withdraw($user->getAddress()),
                default => $this->billing->resume($user->getAddress()),
            };
            $this->addFlash('saved', ['cancel' => 'Your cancellation is recorded. A confirmation was sent to your mailbox.', 'withdraw' => 'Your withdrawal is recorded. A confirmation was sent to your mailbox.', 'resume' => 'Your subscription goes on.'][$do]);
        } catch (StripeException $e) {
            $this->addFlash('error', $e->getMessage());
        }

        return $this->back();
    }

    // ---- For visitors

    #[Route('/pricing', name: 'app_pricing', methods: ['GET'])]
    #[Route('/{_locale}/pricing', name: 'app_pricing_locale', requirements: ['_locale' => Locales::PATTERN], methods: ['GET'])]
    public function pricing(): Response
    {
        if (!$this->plans->enabled()) {
            throw new NotFoundHttpException();
        }

        return $this->render('public/pricing.html.twig', ['offers' => $this->offers->offered(), 'payable' => $this->billing->isAvailable()]);
    }

    /** Ending a contract without finding one's way in: reachable from every page. */
    #[Route('/{do}', name: 'app_end_contract', requirements: ['do' => 'cancel|withdraw'], methods: ['GET', 'POST'])]
    public function endContract(string $do, Request $request, InstanceSettingsRepository $instance, ServiceMailer $mailer, LoggerInterface $logger, #[Target('end_contract')] RateLimiterFactoryInterface $limiter): Response
    {
        if ($this->isGranted('ROLE_USER')) {
            return $this->redirectToRoute('app_plan_end', ['do' => $do]);
        }
        $sent = false;
        $error = null;
        if ($request->isMethod('POST')) {
            $p = $request->getPayload();
            $support = $instance->current()->supportAddress;
            $address = mb_strtolower(trim($p->getString('address')));
            $contact = mb_strtolower(trim($p->getString('contact')));
            $name = mb_substr(trim((string) preg_replace('/[\p{C}]+/u', ' ', $p->getString('name'))), 0, 120);
            if (!$this->isCsrfTokenValid('end-contract', $p->getString('_token'))) {
                throw new BadRequestHttpException('Invalid CSRF token.');
            }
            $error = match (true) {
                false === filter_var($address, \FILTER_VALIDATE_EMAIL) || false === filter_var($contact, \FILTER_VALIDATE_EMAIL) || '' === $name => 'Fill in every field.',
                !str_ends_with($address, '@'.$this->domain) => 'This address is not one of ours.',
                !$limiter->create((string) $request->getClientIp())->consume()->isAccepted(), !$limiter->create('contact:'.$contact)->consume()->isAccepted() => 'Too many requests',
                '' === $support => 'Write to the people who run this service: their address is in the legal notice.',
                default => null,
            };
            if (null === $error) {
                try {
                    $date = new \DateTimeImmutable()->format('Y-m-d H:i T');
                    $mailer->send($support, 'withdraw' === $do ? 'Withdrawal: '.$address : 'Cancellation: '.$address, "{$name} asks to ".('withdraw' === $do ? 'withdraw from' : 'cancel')." the contract of {$address}, on {$date}.\nAnswer to: {$contact}\n\nMake sure that it is the owner before acting.");
                    $mailer->send($contact, 'withdraw' === $do ? 'Your withdrawal was received' : 'Your cancellation was received', "Address: {$address}\nDate: {$date}\n\nIf you did not ask for this, ignore this message: nothing changes without the owner.");
                    $sent = true;
                } catch (AgentException $e) {
                    $logger->error('End of contract not sent: {error}', ['error' => $e->getMessage()]);
                    $error = 'The message could not be sent. Try again in a moment.';
                }
            }
        }

        return $this->render('public/end_contract.html.twig', ['do' => $do, 'sent' => $sent, 'error' => $error], new Response(status: null === $error ? 200 : 422));
    }

    #[Route('/webhooks/stripe', name: 'app_stripe_webhook', methods: ['POST'])]
    public function webhook(Request $request, LoggerInterface $logger): Response
    {
        $event = \strlen($request->getContent()) <= 1_000_000 ? $this->stripe->event($request->getContent(), (string) $request->headers->get('Stripe-Signature')) : null;
        if (null === $event) {
            return new Response('', 400);
        }
        try {
            $this->billing->handle($event);
        } catch (StripeException $e) {
            // Not 2xx: Stripe sends it again.
            $logger->error('Stripe event: {error}', ['error' => $e->getMessage()]);

            return new Response('', 503);
        }

        return new Response('', 204);
    }

    private function back(): RedirectResponse
    {
        return $this->redirectToRoute('app_settings_plan', status: Response::HTTP_SEE_OTHER);
    }
}
