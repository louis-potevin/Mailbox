<?php

declare(strict_types=1);

namespace App\Controller;

use App\Http\LocalUrl;
use App\Repository\PasskeyRepository;
use App\Security\Credentials;
use App\Security\MailKey;
use App\Security\MailUser;
use App\Security\Passkey\PasskeyException;
use App\Security\Passkey\Passkeys;
use App\Security\RequiresSudo;
use App\Security\Sudo;
use App\Server\SecurityNotifier;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\HttpKernel\Exception\NotFoundHttpException;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Security\Http\Attribute\CurrentUser;
use Symfony\Component\Security\Http\Attribute\IsCsrfTokenValid;
use Symfony\Contracts\Translation\TranslatorInterface;

/** Passkeys: creating, using and removing them. */
final class PasskeyController extends AbstractController
{
    public function __construct(
        private readonly Passkeys $passkeys,
        private readonly PasskeyRepository $repository,
        private readonly SecurityNotifier $notifier,
        private readonly TranslatorInterface $translator,
    ) {
    }

    #[Route('/passkey/options', name: 'app_passkey_options', methods: ['POST'])]
    public function options(Request $request): JsonResponse
    {
        return new JsonResponse($this->passkeys->request($request), headers: ['Cache-Control' => 'no-store']);
    }

    /** Handled by PasskeyAuthenticator. */
    #[Route('/passkey/login', name: 'app_passkey_login', methods: ['POST'])]
    public function login(): JsonResponse
    {
        return new JsonResponse(['error' => $this->translator->trans('This passkey was refused.')], Response::HTTP_UNAUTHORIZED);
    }

    #[Route('/confirm/passkey/options', name: 'app_sudo_passkey_options', methods: ['POST'])]
    public function confirmOptions(Request $request, #[CurrentUser] MailUser $user): JsonResponse
    {
        return new JsonResponse($this->passkeys->request($request, $user->getAddress()), headers: ['Cache-Control' => 'no-store']);
    }

    #[Route('/confirm/passkey', name: 'app_sudo_passkey', methods: ['POST'])]
    public function confirm(Request $request, #[CurrentUser] MailUser $user, Sudo $sudo): JsonResponse
    {
        try {
            [$passkey] = $this->passkeys->check($request, $request->getPayload()->getString('credential'), $request->getPayload()->getString('prf'));
            if ($passkey->owner !== $user->getAddress()) {
                throw new PasskeyException('This passkey is of another account.');
            }
        } catch (PasskeyException $e) {
            return $this->refuse($e);
        }
        $sudo->grant($request);

        return new JsonResponse(['to' => LocalUrl::check($request->getPayload()->getString('back')) ?? $this->generateUrl('app_settings_security')]);
    }

    #[Route('/settings/security/passkeys/options', name: 'app_passkey_new_options', methods: ['POST'])]
    #[RequiresSudo]
    public function creation(Request $request, #[CurrentUser] MailUser $user): JsonResponse
    {
        return new JsonResponse($this->passkeys->creation($request, $user->getAddress()), headers: ['Cache-Control' => 'no-store']);
    }

    #[Route('/settings/security/passkeys', name: 'app_passkey_new', methods: ['POST'])]
    #[RequiresSudo]
    public function create(Request $request, #[CurrentUser] MailUser $user, MailKey $mailKey, Credentials $credentials): JsonResponse
    {
        $p = $request->getPayload();
        try {
            if (!$this->passkeys->isAvailable()) {
                throw new PasskeyException('Passkeys are not available.');
            }
            $key = $mailKey->current() ?? throw new PasskeyException('Your messages are locked: unlock them first.');
            $this->passkeys->register($request, $user->getAddress(), $p->getString('name'), $p->getString('credential'), $p->getString('prf'), ['mail' => $key, 'account' => base64_encode($credentials->key($request, $user->getAddress()))]);
        } catch (PasskeyException $e) {
            return $this->refuse($e);
        }
        $this->notifier->alert($user->getAddress(), 'New passkey', 'A passkey was added to your account. It signs in without your password.');
        $this->addFlash('done', 'Passkey created');

        return new JsonResponse(['to' => $this->generateUrl('app_settings_security').'#passkeys']);
    }

    #[Route('/settings/security/passkeys/{id}/delete', name: 'app_passkey_delete', requirements: ['id' => '[0-9a-f]{24}'], methods: ['POST'])]
    #[RequiresSudo]
    #[IsCsrfTokenValid('settings')]
    public function delete(string $id, #[CurrentUser] MailUser $user): Response
    {
        $passkey = $this->repository->findOneBy(['id' => $id, 'owner' => $user->getAddress()]) ?? throw new NotFoundHttpException();
        $this->repository->remove($passkey);
        $this->notifier->alert($user->getAddress(), 'Passkey removed', 'A passkey was removed from your account.');
        $this->addFlash('done', 'Passkey removed');

        return $this->redirectToRoute('app_settings_security', status: Response::HTTP_SEE_OTHER);
    }

    private function refuse(PasskeyException $e): JsonResponse
    {
        return new JsonResponse(['error' => $this->translator->trans($e->getMessage())], Response::HTTP_UNPROCESSABLE_ENTITY);
    }
}
