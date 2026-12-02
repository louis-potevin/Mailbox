<?php

declare(strict_types=1);

namespace App\Controller;

use App\Locale\Locales;
use App\News\News;
use App\Security\MailUser;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;

/** What changed, day by day. */
final class NewsController extends AbstractController
{
    #[Route('/news', name: 'app_news', methods: ['GET'])]
    #[Route('/{_locale}/news', name: 'app_news_locale', requirements: ['_locale' => Locales::PATTERN], methods: ['GET'])]
    public function index(Request $request, News $news): Response
    {
        $days = $news->all($request->getLocale());
        $asked = $request->query->getString('date');
        // No notes that day: the last ones before it.
        $date = isset($days[$asked]) ? $asked : (array_find(array_keys($days), static fn (string $d): bool => '' === $asked || $d <= $asked) ?? array_key_last($days));
        $user = $this->getUser();
        if ($user instanceof MailUser && $this->isGranted('ROLE_USER')) {
            $news->markSeen($user->getAddress());
        }

        return $this->render('public/news.html.twig', ['days' => array_keys($days), 'date' => $date, 'asked' => $asked, 'notes' => null === $date ? [] : ($days[$date] ?? [])]);
    }
}
