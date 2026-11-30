<?php

declare(strict_types=1);

namespace App\Controller;

use App\Beta\Features;
use App\Repository\UserSettingsRepository;
use App\Security\MailUser;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Security\Http\Attribute\CurrentUser;

/** Experimental tools, turned on and off by each user. */
final class BetaController extends AbstractController
{
    #[Route('/settings/experimental', name: 'app_settings_beta', methods: ['GET', 'POST'])]
    public function index(Request $request, #[CurrentUser] MailUser $user, Features $features, UserSettingsRepository $settings): Response
    {
        $address = $user->getAddress();
        if ($request->isMethod('POST')) {
            if (!$this->isCsrfTokenValid('settings', $request->getPayload()->getString('_token')) || !$features->included($address)) {
                throw $this->createAccessDeniedException();
            }
            $own = $settings->forAddress($address);
            foreach ($features->offered() as $feature) {
                $own->beta[$feature->value] = $request->getPayload()->getBoolean($feature->value);
            }
            $settings->save($own);
            $this->addFlash('done', 'Settings saved');

            return $this->redirectToRoute('app_settings_beta', status: Response::HTTP_SEE_OTHER);
        }
        $on = [];
        foreach ($features->offered() as $feature) {
            $on[$feature->value] = $features->isOn($feature, $address);
        }

        return $this->render('settings/beta.html.twig', ['section' => 'beta', 'features' => $features->offered(), 'on' => $on, 'included' => $features->included($address)]);
    }
}
