<?php

declare(strict_types=1);

namespace App\Controller;

use App\Mail\MailboxReader;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;

/**
 * Everywhere one can go, for the command palette (Ctrl+K): the same menus
 * as the mail and the settings, so both always agree.
 */
final class PaletteController extends AbstractController
{
    #[Route('/palette', name: 'app_palette', methods: ['GET'])]
    public function __invoke(MailboxReader $reader): Response
    {
        $response = $this->render('layout/palette.html.twig', ['folders' => $reader->folders(), 'current' => null, 'view' => 'palette', 'section' => '']);
        $response->headers->set('Cache-Control', 'private, no-store');

        return $response;
    }
}
