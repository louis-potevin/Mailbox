<?php

declare(strict_types=1);

namespace App\Controller;

use App\Billing\Plans;
use App\Mail\MailboxReader;
use App\Repository\AdventClaimRepository;
use App\Repository\AdventGiftRepository;
use App\Seasonal\Advent;
use App\Seasonal\AdventDoor;
use App\Seasonal\AdventRefused;
use App\Security\MailUser;
use Psr\Clock\ClockInterface;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\HttpKernel\Exception\NotFoundHttpException;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Security\Http\Attribute\CurrentUser;
use Symfony\Component\Security\Http\Attribute\IsCsrfTokenValid;

/** The Advent calendar: a door a day, from 1 to 25 December. */
#[Route('/advent')]
final class AdventController extends AbstractController
{
    public function __construct(
        private readonly AdventDoor $door,
        private readonly AdventGiftRepository $gifts,
        private readonly AdventClaimRepository $claims,
        private readonly Plans $plans,
        private readonly ClockInterface $clock,
    ) {
    }

    #[Route('', name: 'app_advent', methods: ['GET'])]
    public function index(MailboxReader $reader, #[CurrentUser] MailUser $user): Response
    {
        $now = $this->clock->now();
        if (!$this->door->isOpen($now)) {
            throw new NotFoundHttpException();
        }
        $owner = $user->getAddress();
        $year = Advent::year($now);
        $plan = $this->plans->of($owner);
        // Only today's gift and those already received leave the server.
        $gifts = null === $plan ? [] : $this->gifts->of($plan);

        return $this->render('advent/index.html.twig', [
            'view' => 'advent', 'current' => null, 'label' => null,
            'folders' => $reader->folders(), 'quota' => $reader->quota(),
            'today' => Advent::day($now), 'year' => $year,
            'doors' => array_map(static fn (int $day): bool => isset($gifts[$day]), array_combine(range(1, Advent::LAST), range(1, Advent::LAST))),
            'opened' => $this->claims->opened($owner, $year),
            'trial' => $this->claims->trial($owner, $now),
            'kept' => ['aliases' => $this->claims->total($owner, 'aliases'), 'filters' => $this->claims->total($owner, 'filters'), 'storage' => $this->claims->total($owner, 'storage')],
        ]);
    }

    #[Route('/{day}', name: 'app_advent_open', requirements: ['day' => '\d{1,2}'], methods: ['POST'])]
    #[IsCsrfTokenValid('advent')]
    public function open(int $day, #[CurrentUser] MailUser $user): Response
    {
        try {
            $this->door->open($user->getAddress(), $day, $this->clock->now());
        } catch (AdventRefused $refused) {
            $this->addFlash('error', $refused->getMessage());
        }

        return $this->redirectToRoute('app_advent', ['_fragment' => 'door-'.$day], Response::HTTP_SEE_OTHER);
    }
}
