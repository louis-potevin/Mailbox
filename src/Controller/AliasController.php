<?php

declare(strict_types=1);

namespace App\Controller;

use App\Http\Input;
use App\Repository\AliasRepository;
use App\Security\MailUser;
use App\Server\AgentException;
use App\Server\Aliases;
use App\Server\MailServerAgent;
use App\Server\SecurityNotifier;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\DependencyInjection\Attribute\Autowire;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\HttpKernel\Exception\NotFoundHttpException;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Security\Http\Attribute\CurrentUser;

use function Symfony\Component\Translation\t;

/** Settings › Addresses. */
final class AliasController extends AbstractController
{
    #[Route('/settings/addresses', name: 'app_settings_aliases', methods: ['GET', 'POST'])]
    public function index(Request $request, #[CurrentUser] MailUser $user, Aliases $aliases, AliasRepository $repository, MailServerAgent $agent, SecurityNotifier $notifier, #[Autowire(param: 'mailbox.domain')] string $domain): Response
    {
        $owner = $user->getAddress();
        $p = $request->getPayload();
        $error = null;
        if ($request->isMethod('POST')) {
            if (!$this->isCsrfTokenValid('settings', $p->getString('_token'))) {
                throw $this->createAccessDeniedException();
            }
            try {
                if ('sign' === $p->getString('do')) {
                    $alias = $repository->findOneBy(['id' => Input::int($p, 'id'), 'owner' => $owner]) ?? throw new NotFoundHttpException();
                    $aliases->sign($alias, $p->getString('signature'));
                    $this->addFlash('saved', '' === $alias->signature ? t('{address} signs like your main address', ['address' => $alias->address]) : t('Signature of {address} saved', ['address' => $alias->address]));
                } elseif ('delete' === $p->getString('do')) {
                    $alias = $repository->findOneBy(['id' => Input::int($p, 'id'), 'owner' => $owner]) ?? throw new NotFoundHttpException();
                    $aliases->remove($alias);
                    $this->addFlash('done', t('{address} no longer receives', ['address' => $alias->address]));
                } else {
                    $alias = $aliases->create($owner, $p->getString('name'), $p->getString('note'));
                    $notifier->alert($owner, 'New address', 'The address {address} was added to your account.', ['address' => $alias->address]);
                    $this->addFlash('done', t('{address} is yours', ['address' => $alias->address]));
                }

                return $this->redirectToRoute('app_settings_aliases', status: Response::HTTP_SEE_OTHER);
            } catch (\InvalidArgumentException|AgentException $e) {
                $error = $e->getMessage();
            }
        }

        return $this->render('settings/aliases.html.twig', [
            'section' => 'aliases', 'aliases' => $repository->forOwner($owner), 'allowed' => $aliases->allowed($owner), 'agent' => $agent->isConfigured(), 'domain' => $domain,
            'error' => $error, 'name' => $p->getString('name'), 'note' => $p->getString('note'),
        ], new Response(status: null === $error ? 200 : 422));
    }
}
