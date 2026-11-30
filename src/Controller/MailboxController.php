<?php

declare(strict_types=1);

namespace App\Controller;

use App\Entity\Label;
use App\Entity\UserSettings;
use App\Http\LocalUrl;
use App\Imap\ImapClient;
use App\Imap\SearchCriteria;
use App\Mail\FolderView;
use App\Mail\MailboxReader;
use App\Mail\MailboxWriter;
use App\Mail\MessageSummary;
use App\Mail\SearchQuery;
use App\Repository\InstanceSettingsRepository;
use App\Repository\LabelRepository;
use App\Repository\UserSettingsRepository;
use App\Security\MailUser;
use App\Twig\MailExtension;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\HeaderUtils;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\RedirectResponse;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\HttpKernel\Exception\BadRequestHttpException;
use Symfony\Component\HttpKernel\Exception\NotFoundHttpException;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Routing\Requirement\Requirement;

use function Symfony\Component\Translation\t;

final class MailboxController extends AbstractController
{
    public function __construct(
        private readonly MailboxReader $reader,
        private readonly MailboxWriter $writer,
        private readonly LabelRepository $labels,
        private readonly UserSettingsRepository $settings,
    ) {
    }

    #[Route('/', name: 'app_mailbox', methods: ['GET'])]
    public function index(InstanceSettingsRepository $instance): Response
    {
        if (!$this->isGranted('ROLE_USER')) {
            return $instance->current()->homePage ? $this->forward(PublicController::class.'::home') : $this->redirectToRoute('app_login');
        }

        return $this->redirectToRoute('app_folder', ['path' => 'INBOX']);
    }

    #[Route('/folder/{path}', name: 'app_folder', requirements: ['path' => Requirement::CATCH_ALL], methods: ['GET'])]
    public function folder(string $path, Request $request): Response
    {
        $folder = $this->reader->folder($path) ?? throw new NotFoundHttpException(\sprintf('No folder "%s".', $path));
        $query = SearchQuery::parse($request->query->getString('q'));

        return $this->renderList($this->folderView($folder, $request, $query));
    }

    /** Messages per page, chosen from the list itself. */
    #[Route('/page-size', name: 'app_page_size', methods: ['POST'])]
    public function pageSize(Request $request): RedirectResponse
    {
        if (!$this->isCsrfTokenValid('mail-action', $request->getPayload()->getString('_token'))) {
            throw new BadRequestHttpException('Invalid CSRF token.');
        }
        $size = $request->getPayload()->getInt('size');
        if (\in_array($size, UserSettings::PAGE_SIZES, true)) {
            $settings = $this->settings->forAddress($this->address());
            $settings->pageSize = $size;
            $this->settings->save($settings);
        }

        return $this->redirect(LocalUrl::check($request->getPayload()->getString('back')) ?? $this->generateUrl('app_mailbox'), Response::HTTP_SEE_OTHER);
    }

    /**
     * @return array<string, mixed> the list of a folder: filter, search, page
     */
    private function folderView(FolderView $folder, Request $request, SearchQuery $query): array
    {
        $filter = \in_array($request->query->getString('filter'), ['unread', 'starred'], true) ? $request->query->getString('filter') : 'all';
        $criteria = $this->listCriteria($query, $filter);
        $settings = $this->settings->forAddress($this->address());
        // A search shows the messages it found, not whole conversations.
        $conversations = $query->isEmpty() && 'all' === $filter && !$folder->is('\\Drafts')
            && $settings->conversationView;

        return [
            'view' => 'folder',
            'title' => $folder->isInbox() ? 'folder.Inbox' : (null !== $folder->specialUse ? 'folder.'.ltrim($folder->specialUse, '\\') : $folder->name),
            'current' => $folder,
            'query' => $query->raw,
            'filter' => $filter,
            'page' => $this->reader->page($folder->path, $request->query->getInt('page', 1), $criteria, $conversations, $settings->pageSize),
            'conversations' => $conversations,
            'route' => ['app_folder', array_filter(['path' => $folder->path, 'q' => $query->raw, 'filter' => 'all' === $filter ? null : $filter])],
        ];
    }

    #[Route('/starred', name: 'app_starred', methods: ['GET'])]
    public function starred(Request $request): Response
    {
        return $this->renderList([
            'view' => 'starred',
            'title' => 'Starred',
            'current' => null,
            'query' => '',
            'page' => $this->reader->searchEverywhere(SearchCriteria::all()->flag('FLAGGED')),
            'route' => ['app_starred', []],
        ]);
    }

    #[Route('/label/{id}', name: 'app_label', requirements: ['id' => '\d+'], methods: ['GET'])]
    public function label(int $id, Request $request): Response
    {
        $label = $this->ownLabel($id);

        return $this->renderList([
            'view' => 'label',
            'title' => $label->name,
            'label' => $label,
            'current' => null,
            'query' => '',
            'page' => $this->reader->searchEverywhere(SearchCriteria::all()->keyword($label->keyword)),
            'route' => ['app_label', ['id' => $id]],
        ]);
    }

    #[Route('/search', name: 'app_search', methods: ['GET'])]
    public function search(Request $request): Response
    {
        $query = SearchQuery::parse($request->query->getString('q'));
        if ($query->isEmpty()) {
            return $this->redirectToRoute('app_mailbox');
        }

        return $this->renderList([
            'view' => 'search',
            'title' => 'Search',
            'current' => null,
            'query' => $query->raw,
            'page' => $this->reader->searchEverywhere($this->criteria($query)),
            'route' => ['app_search', ['q' => $query->raw]],
        ]);
    }

    #[Route('/message/{uid}/{path}', name: 'app_message', requirements: ['uid' => '\d+', 'path' => Requirement::CATCH_ALL], methods: ['GET'])]
    public function message(int $uid, string $path, Request $request): Response
    {
        $settings = $this->settings->forAddress($this->address());
        $showImages = $request->query->getBoolean('images') || $settings->alwaysShowImages;
        try {
            $message = $this->reader->message($path, $uid, $showImages, 'always' === $settings->markAsRead);
        } catch (\InvalidArgumentException $e) {
            throw new NotFoundHttpException($e->getMessage(), $e);
        }
        $conversation = $settings->conversationView ? $this->reader->conversation($path, $message) : [];
        // Opening a conversation reads all of it.
        if ('always' === $settings->markAsRead) {
            $unread = array_filter($conversation, static fn (MessageSummary $m): bool => !$m->seen && $m->folder === $path && $m->uid !== $uid);
            $this->reader->markSeen($path, array_map(static fn (MessageSummary $m): int => $m->uid, array_values($unread)));
        }
        $folder = $this->reader->folder($path);
        $threadUids = array_values(array_unique([$uid, ...array_map(static fn (MessageSummary $m): int => $m->uid, array_filter($conversation, static fn (MessageSummary $m): bool => $m->folder === $path))]));

        $context = ['thread_uids' => $threadUids, 'message' => $message, 'folder' => $folder, 'folders' => $this->reader->folders(), 'show_images' => $showImages, 'conversation' => $conversation];

        // Opened in the reading pane: only the pane is replaced, the list and
        // the folders stay as they are.
        if ('reader' === $request->headers->get('Turbo-Frame')) {
            return $this->render('mailbox/_reader.html.twig', $context + ['in_frame' => true]);
        }
        if (null === $folder) {
            throw new NotFoundHttpException();
        }

        return $this->renderList($this->folderView($folder, $request, SearchQuery::parse('')) + $context);
    }

    /**
     * One message of a conversation, unfolded in the reading pane.
     */
    #[Route('/part/{uid}/{path}', name: 'app_message_part', requirements: ['uid' => '\d+', 'path' => Requirement::CATCH_ALL], methods: ['GET'])]
    public function part(int $uid, string $path, Request $request): Response
    {
        $settings = $this->settings->forAddress($this->address());
        $showImages = $request->query->getBoolean('images') || $settings->alwaysShowImages;
        try {
            $message = $this->reader->message($path, $uid, $showImages, 'always' === $settings->markAsRead);
        } catch (\InvalidArgumentException $e) {
            throw new NotFoundHttpException($e->getMessage(), $e);
        }

        return $this->render('mailbox/_part.html.twig', ['message' => $message, 'folder' => $this->reader->folder($path), 'show_images' => $showImages]);
    }

    #[Route('/attachment/{uid}/{index}/{path}', name: 'app_attachment', requirements: ['uid' => '\d+', 'path' => Requirement::CATCH_ALL, 'index' => '\d+'], methods: ['GET'])]
    public function attachment(int $uid, string $path, int $index, Request $request): Response
    {
        try {
            $file = $this->reader->attachment($path, $uid, $index);
        } catch (\InvalidArgumentException $e) {
            throw new NotFoundHttpException($e->getMessage(), $e);
        }
        // Only images and PDFs may open in the browser, under a policy that
        // forbids scripts; anything else is a download, never rendered on
        // this origin.
        $previewable = \in_array($file['mimeType'], ['image/png', 'image/jpeg', 'image/gif', 'image/webp', 'application/pdf'], true);
        $inline = $previewable && $request->query->getBoolean('view');

        return new Response($file['content'], 200, [
            'Content-Type' => $previewable ? $file['mimeType'] : 'application/octet-stream',
            'Content-Disposition' => HeaderUtils::makeDisposition($inline ? HeaderUtils::DISPOSITION_INLINE : HeaderUtils::DISPOSITION_ATTACHMENT, $file['filename'], self::asciiName($file['filename'])),
            'Content-Security-Policy' => "default-src 'none'; img-src 'self' data:; object-src 'self'; style-src 'unsafe-inline'; sandbox",
            'X-Content-Type-Options' => 'nosniff',
            'Cache-Control' => 'private, max-age=3600',
        ]);
    }

    /**
     * The HTML body as its own document, for the reading pane's iframe. It
     * carries its own Content Security Policy (an iframe from srcdoc would
     * inherit the application's): no scripts, no remote loads except images
     * when asked, sandboxed.
     */
    #[Route('/body/{uid}/{path}', name: 'app_message_body', requirements: ['uid' => '\d+', 'path' => Requirement::CATCH_ALL], methods: ['GET'])]
    public function body(int $uid, string $path, Request $request): Response
    {
        $images = $request->query->getBoolean('images') || $this->settings->forAddress($this->address())->alwaysShowImages;
        try {
            $message = $this->reader->message($path, $uid, $images, false);
        } catch (\InvalidArgumentException $e) {
            throw new NotFoundHttpException($e->getMessage(), $e);
        }
        $response = $this->render('mailbox/_mail_document.html.twig', ['body' => $message->html ?? '', 'remote_images' => $images]);
        $response->headers->add([
            'Content-Security-Policy' => \sprintf("default-src 'none'; style-src 'unsafe-inline'; img-src data:%s; form-action 'none'; base-uri 'none'; frame-ancestors 'self'; sandbox allow-same-origin allow-popups allow-popups-to-escape-sandbox", $images ? ' https: http:' : ''),
            'X-Content-Type-Options' => 'nosniff',
            'Referrer-Policy' => 'no-referrer',
            'Cache-Control' => 'private, no-store',
        ]);

        return $response;
    }

    #[Route('/source/{uid}/{path}', name: 'app_message_source', requirements: ['uid' => '\d+', 'path' => Requirement::CATCH_ALL], methods: ['GET'])]
    public function source(int $uid, string $path): Response
    {
        try {
            $source = $this->reader->source($path, $uid);
        } catch (\InvalidArgumentException $e) {
            throw new NotFoundHttpException($e->getMessage(), $e);
        }

        return new Response($source, 200, [
            'Content-Type' => 'text/plain; charset=utf-8',
            'Content-Security-Policy' => "default-src 'none'; sandbox",
            'X-Content-Type-Options' => 'nosniff',
        ]);
    }

    /**
     * Actions on messages, from the list (several selected) or the reading
     * pane (one message, then the next one opens).
     */
    #[Route('/actions/{path}', name: 'app_message_action', requirements: ['path' => Requirement::CATCH_ALL], methods: ['POST'])]
    public function action(string $path, Request $request): RedirectResponse
    {
        $payload = $request->getPayload();
        if (!$this->isCsrfTokenValid('mail-action', $payload->getString('_token'))) {
            throw new BadRequestHttpException('Invalid CSRF token.');
        }
        // A button of one row sends "single" (uid:action); the toolbar sends
        // the selected uids and "action".
        $single = $payload->getString('single');
        if (1 === preg_match('/^(\d+(?:,\d+)*):([a-z-]+)$/', $single, $m)) {
            [$uids, $action] = [array_map(intval(...), explode(',', $m[1])), $m[2]];
        } else {
            // A selected line may stand for a whole conversation ("12,15").
            // or for a whole range when undoing ("12:4000").
            $uids = ImapClient::parseSet(implode(',', array_filter($payload->all('uids'), is_string(...))));
            $action = $payload->getString('action');
        }
        $target = $payload->getString('target') ?: null;
        // Menu buttons carry their action in their name.
        foreach (['move_to' => 'move', 'label_add' => 'label', 'label_remove' => 'unlabel'] as $field => $menuAction) {
            if ('' !== $payload->getString($field)) {
                [$action, $target] = [$menuAction, $payload->getString($field)];
            }
        }

        // From the reading pane: after a move, open the next message; after
        // a change that keeps it in place, show it again.
        $fromReader = 'next' === $payload->getString('then');
        $opened = $payload->getInt('opened') ?: ($uids[0] ?? 0);
        $moves = \in_array($action, ['archive', 'trash', 'junk', 'not-junk', 'delete', 'move', 'restore'], true);
        $next = $fromReader && $moves ? $this->neighbour($path, $uids) : null;

        try {
            $done = 'all' === $payload->getString('scope')
                ? $this->writer->applyToAll($path, $this->listCriteria(SearchQuery::parse($payload->getString('q')), $payload->getString('filter')), $action, $target)
                : $this->writer->apply($path, $uids, $action, $target);
            $this->addFlash('done', match (true) {
                'move_back' === $payload->getString('then') => t('Undone'),
                $done->canUndo() => $done,
                default => $done->message,
            });
        } catch (\InvalidArgumentException $e) {
            $this->addFlash('error', $e->getMessage());
        }

        $back = $payload->getString('back');
        if (null !== $next) {
            return $this->redirectToRoute('app_message', ['uid' => $next, 'path' => $path], Response::HTTP_SEE_OTHER);
        }
        if ($fromReader && !$moves && 'unread' !== $action) {
            return $this->redirectToRoute('app_message', ['uid' => $opened, 'path' => $path], Response::HTTP_SEE_OTHER);
        }

        return $this->redirect(LocalUrl::check($back) ?? $this->generateUrl('app_folder', ['path' => $path]), Response::HTTP_SEE_OTHER);
    }

    #[Route('/read-all/{path}', name: 'app_folder_read_all', requirements: ['path' => '.+'], methods: ['POST'])]
    public function readAll(string $path, Request $request): RedirectResponse
    {
        if (!$this->isCsrfTokenValid('mail-action', $request->getPayload()->getString('_token'))) {
            throw new BadRequestHttpException('Invalid CSRF token.');
        }
        $this->reader->folder($path) ?? throw new NotFoundHttpException();
        $this->addFlash('done', t('done.marked read', ['n' => $this->writer->markAllRead($path)]));

        return $this->redirectToRoute('app_folder', ['path' => $path], Response::HTTP_SEE_OTHER);
    }

    /**
     * What changed since the page was shown: counters, new messages.
     */
    #[Route('/live', name: 'app_live', methods: ['GET'])]
    public function live(Request $request): JsonResponse
    {
        $counts = [];
        $inbox = null;
        foreach ($this->reader->folders() as $folder) {
            $counts[MailExtension::domId('count', $folder->path)] = $folder->is('\\Drafts') ? $folder->total : ($folder->is('\\Sent') || $folder->is('\\Trash') ? 0 : $folder->unseen);
            $inbox ??= $folder->isInbox() ? $folder : null;
        }
        // The client sends the last UID it knows; without one it only learns it.
        $since = $request->query->getInt('since');
        [$last, $new] = $this->reader->arrivals($since);

        return new JsonResponse([
            'counts' => $counts,
            'unseen' => $inbox->unseen ?? 0,
            'last' => $last,
            'new' => array_map(static fn (MessageSummary $m) => ['uid' => $m->uid, 'from' => $m->from->label(), 'subject' => $m->subject], $new),
        ], headers: ['Cache-Control' => 'no-store']);
    }

    #[Route('/empty/{path}', name: 'app_folder_empty', requirements: ['path' => Requirement::CATCH_ALL], methods: ['POST'])]
    public function emptyFolder(string $path, Request $request): RedirectResponse
    {
        if (!$this->isCsrfTokenValid('mail-action', $request->getPayload()->getString('_token'))) {
            throw new BadRequestHttpException('Invalid CSRF token.');
        }
        $folder = $this->reader->folder($path);
        if (null === $folder || !$folder->is('\\Trash') && !$folder->is('\\Junk')) {
            throw new BadRequestHttpException('Only Trash and Junk can be emptied.');
        }
        $count = $this->writer->emptyFolder($path);
        $this->addFlash('done', t('done.deleted', ['n' => $count]));

        return $this->redirectToRoute('app_folder', ['path' => $path], Response::HTTP_SEE_OTHER);
    }

    /**
     * @param array<string, mixed> $context
     */
    private function renderList(array $context): Response
    {
        $context += ['message' => null, 'folder' => null, 'show_images' => false, 'conversation' => [], 'thread_uids' => [], 'label' => null, 'filter' => 'all'];
        $context['folders'] = $this->reader->folders();
        $context['quota'] = $this->reader->quota();

        return $this->render('mailbox/index.html.twig', $context);
    }

    private function listCriteria(SearchQuery $query, string $filter): SearchCriteria
    {
        $criteria = $this->criteria($query);

        return match ($filter) {
            'unread' => $criteria->flag('UNSEEN'),
            'starred' => $criteria->flag('FLAGGED'),
            default => $criteria,
        };
    }

    private function criteria(SearchQuery $query): SearchCriteria
    {
        $address = $this->address();

        return $query->criteria(fn (string $name): ?string => $this->labels->findByName($address, $name)?->keyword);
    }

    /**
     * The message shown after acting on one: the next older one, or the
     * newer one at the end of the list.
     *
     * @param list<int> $uids
     */
    private function neighbour(string $path, array $uids): ?int
    {
        try {
            $page = $this->reader->page($path, 1, null, $this->settings->forAddress($this->address())->conversationView);
        } catch (\InvalidArgumentException) {
            return null;
        }
        foreach ($page->messages as $i => $line) {
            if ([] !== array_intersect([$line->uid, ...$line->threadUids], $uids)) {
                return ($page->messages[$i + 1] ?? $page->messages[$i - 1] ?? null)?->uid;
            }
        }

        return null;
    }

    private function ownLabel(int $id): Label
    {
        $label = $this->labels->find($id);
        if (null === $label || $label->owner !== mb_strtolower($this->address())) {
            throw new NotFoundHttpException();
        }

        return $label;
    }

    private function address(): string
    {
        $user = $this->getUser();
        \assert($user instanceof MailUser);

        return $user->getAddress();
    }

    private static function asciiName(string $name): string
    {
        $ascii = preg_replace('/[^\x20-\x7e]/', '_', $name) ?? 'attachment';

        return str_replace(['"', '%', '/', '\\'], '_', $ascii);
    }
}
