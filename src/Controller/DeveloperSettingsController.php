<?php

declare(strict_types=1);

namespace App\Controller;

use App\Api\ApiLimits;
use App\Api\PublicUrl;
use App\Api\Scope;
use App\Api\TokenManager;
use App\Entity\ApiToken;
use App\Http\Input;
use App\Repository\ApiTokenRepository;
use App\Repository\InstanceSettingsRepository;
use App\Security\MailUser;
use App\Security\RequiresSudo;
use App\Server\AgentException;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\RedirectResponse;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\HttpKernel\Exception\NotFoundHttpException;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Security\Http\Attribute\CurrentUser;
use Symfony\Component\Security\Http\Attribute\IsCsrfTokenValid;

use function Symfony\Component\Translation\t;

/** Settings › Developers: API tokens and connected applications. */
#[Route('/settings/developers')]
#[RequiresSudo]
final class DeveloperSettingsController extends AbstractController
{
    private const array LIFETIMES = [7, 30, 90, 365];
    private const string SHOW = 'developers.show';

    public function __construct(
        private readonly ApiTokenRepository $tokens,
        private readonly TokenManager $manager,
        private readonly InstanceSettingsRepository $instance,
        private readonly PublicUrl $url,
        private readonly ApiLimits $limits,
    ) {
    }

    #[Route('', name: 'app_settings_developers', methods: ['GET'])]
    public function index(Request $request, #[CurrentUser] MailUser $user): Response
    {
        return $this->page($request, $user, []);
    }

    /**
     * @param array<string, mixed> $context
     */
    private function page(Request $request, MailUser $user, array $context): Response
    {
        $all = $this->tokens->forOwner($user->getAddress());

        return $this->render('settings/developers.html.twig', $context + [
            'section' => 'developers',
            'available' => $this->available(),
            'tokens' => array_filter($all, static fn ($t): bool => !$t->isOAuth()),
            'connected' => array_filter($all, static fn ($t): bool => $t->isOAuth()),
            'scopes' => Scope::cases(),
            'lifetimes' => self::LIFETIMES,
            'url' => $this->url,
            'usage' => $this->limits->usage($user->getAddress()),
            'shown' => $request->getSession()->remove(self::SHOW),
            'error' => null,
            'asked' => null,
        ], new Response(status: isset($context['error']) ? 422 : 200));
    }

    #[Route('/tokens', name: 'app_developers_create', methods: ['POST'])]
    #[IsCsrfTokenValid('settings')]
    public function create(Request $request, #[CurrentUser] MailUser $user): Response
    {
        $p = $request->getPayload();
        $name = mb_substr(trim($p->getString('name')), 0, 80);
        $scopes = Scope::filter($p->all('scopes'));
        $days = Input::int($p, 'days');
        try {
            if (!$this->available()) {
                throw new \InvalidArgumentException('The API is turned off on this service.');
            }
            if ('' === $name || [] === $scopes) {
                throw new \InvalidArgumentException('Give the token a name, and choose what it may do.');
            }
            if (array_any($this->tokens->forOwner($user->getAddress()), static fn (ApiToken $t): bool => !$t->isOAuth() && mb_strtolower($t->name) === mb_strtolower($name))) {
                throw new \InvalidArgumentException('You already have a token with this name.');
            }
            if (\count($this->tokens->forOwner($user->getAddress())) >= 50) {
                throw new \InvalidArgumentException('Remove tokens you no longer use first.');
            }
            $expires = \in_array($days, self::LIFETIMES, true) ? new \DateTimeImmutable("+{$days} days") : null;
            $request->getSession()->set(self::SHOW, [$name, $this->manager->create($user->getAddress(), $name, $scopes, $expires)]);
        } catch (\InvalidArgumentException|AgentException $e) {
            return $this->page($request, $user, ['error' => $e->getMessage(), 'asked' => ['name' => $name, 'scopes' => array_map(static fn (Scope|string $s): string => $s instanceof Scope ? $s->value : $s, $scopes), 'days' => $days]]);
        }

        return $this->redirectToRoute('app_settings_developers', status: Response::HTTP_SEE_OTHER);
    }

    #[Route('/tokens/{id}/revoke', name: 'app_developers_revoke', methods: ['POST'])]
    #[IsCsrfTokenValid('settings')]
    public function revoke(string $id, #[CurrentUser] MailUser $user): RedirectResponse
    {
        $token = $this->tokens->find($id);
        if (null === $token || $token->owner !== mb_strtolower($user->getAddress())) {
            throw new NotFoundHttpException();
        }
        try {
            $this->manager->revoke($token);
            $this->addFlash('done', t('{name} can no longer connect', ['name' => $token->name]));
        } catch (AgentException $e) {
            $this->addFlash('error', $e->getMessage());
        }

        return $this->redirectToRoute('app_settings_developers', status: Response::HTTP_SEE_OTHER);
    }

    private function available(): bool
    {
        return $this->instance->current()->apiEnabled && $this->manager->isAvailable();
    }
}
