<?php

declare(strict_types=1);

namespace App\Controller;

use App\Billing\Plans;
use App\Documentation\Legal;
use App\Entity\UserSettings;
use App\Http\Input;
use App\Repository\InstanceSettingsRepository;
use App\Repository\InvitationRepository;
use App\Repository\UserSettingsRepository;
use App\Server\AccountCloser;
use App\Server\AccountData;
use App\Server\AddressName;
use App\Server\AgentException;
use App\Server\AuditLog;
use App\Server\MailServerAgent;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\DependencyInjection\Attribute\Autowire;
use Symfony\Component\DependencyInjection\Attribute\Target;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\HttpKernel\Exception\BadRequestHttpException;
use Symfony\Component\HttpKernel\Exception\NotFoundHttpException;
use Symfony\Component\RateLimiter\RateLimiterFactoryInterface;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Security\Http\SecurityRequestAttributes;

/**
 * Creating one's own account, when the instance allows it.
 */
final class RegistrationController extends AbstractController
{
    public function __construct(
        private readonly InstanceSettingsRepository $instance,
        private readonly \App\Security\PasswordChecker $passwords,
        private readonly InvitationRepository $invitations,
        private readonly MailServerAgent $agent,
        private readonly AccountCloser $closer,
        private readonly AccountData $data,
        private readonly UserSettingsRepository $settings,
        private readonly AuditLog $audit,
        private readonly Plans $plans,
        #[Target('register')] private readonly RateLimiterFactoryInterface $limiter,
        #[Autowire(param: 'mailbox.domain')] private readonly string $domain,
    ) {
    }

    #[Route('/register', name: 'app_register', methods: ['GET', 'POST'])]
    public function register(Request $request): Response
    {
        if ($this->isGranted('ROLE_USER')) {
            return $this->redirectToRoute('app_mailbox');
        }
        $mode = $this->agent->isConfigured() ? $this->instance->current()->registration : 'closed';
        $code = $request->query->getString('invitation');
        $invitation = $this->invitations->usable($code);
        if ('closed' === $mode || ('invite' === $mode && null === $invitation)) {
            return $this->render('security/register.html.twig', ['closed' => true, 'mode' => $mode], new Response(status: 'closed' === $mode ? 404 : 403));
        }
        $plan = Input::int($request->query, 'plan');
        if ($plan > 0 && $this->plans->enabled()) {
            $request->getSession()->set('_security.main.target_path', $this->generateUrl('app_settings_plan', ['plan' => $plan]));
        }
        $p = $request->getPayload();
        $name = mb_strtolower(trim($p->getString('name')));
        // Whoever types the whole address means the part before the domain.
        if (str_ends_with($name, '@'.$this->domain)) {
            $name = substr($name, 0, -\strlen('@'.$this->domain));
        }
        $error = null;
        if ($request->isMethod('POST')) {
            if (!$this->isCsrfTokenValid('register', $p->getString('_token'))) {
                throw new BadRequestHttpException('Invalid CSRF token.');
            }
            // A field people do not see; programs fill it in.
            if ('' !== $p->getString('website')) {
                throw new NotFoundHttpException();
            }
            $address = $name.'@'.$this->domain;
            $password = $p->getString('password');
            $error = match (true) {
                null !== ($refused = AddressName::refusal($name)) => $refused,
                $this->closer->wasUsed($address) => 'This address is not available.',
                null !== ($weak = $this->passwords->problem($password, $address)) => $weak,
                !$p->getBoolean('terms') => 'Accept the terms of use to continue.',
                $password !== $p->getString('confirm') => 'The two passwords are different.',
                !$this->limiter->create((string) $request->getClientIp())->consume()->isAccepted() => 'Too many accounts were created from your network. Try again tomorrow.',
                default => null,
            };
            if (null === $error) {
                try {
                    $this->agent->createAccount($address, $password, $this->plans->firstQuota());
                    $this->data->erase($address);
                    $settings = $this->settings->forAddress($address);
                    // The language they chose, on their other devices as well.
                    $settings->language = \in_array($request->getLocale(), UserSettings::LANGUAGES, true) ? $request->getLocale() : 'auto';
                    $settings->welcomed = false;
                    $settings->termsVersion = Legal::VERSION;
                    $settings->displayName = mb_substr(trim($p->getString('display_name')), 0, 120);
                    $this->settings->save($settings);
                    if (null !== $invitation) {
                        $invitation->usedBy = $address;
                        $this->invitations->save($invitation);
                    }
                    $this->audit->record('account.register', $address, ['invitation' => $invitation?->note]);
                    $request->getSession()->set(SecurityRequestAttributes::LAST_USERNAME, $address);
                    $this->addFlash('ready', 'Your account is ready: sign in.');

                    return $this->redirectToRoute('app_login', status: Response::HTTP_SEE_OTHER);
                } catch (AgentException $e) {
                    $error = str_contains($e->getMessage(), 'already exists') ? 'This address is not available.' : 'The mail server is unavailable, try again in a moment.';
                }
            }
        }

        return $this->render('security/register.html.twig', ['closed' => false, 'mode' => $mode, 'error' => $error, 'name' => $name, 'display_name' => $p->getString('display_name'), 'terms' => $p->getBoolean('terms'), 'plan' => $plan > 0, 'domain' => $this->domain], new Response(status: null === $error ? 200 : 422));
    }
}
