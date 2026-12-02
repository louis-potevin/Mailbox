<?php

declare(strict_types=1);

namespace App\Controller;

use App\Beta\Feature;
use App\Beta\Features;
use App\Calendar\InvitationReply;
use App\Compose\ComposeException;
use App\Compose\Composer;
use App\Compose\ReadReceipt;
use App\Entity\Contact;
use App\Entity\Label;
use App\Entity\UserSettings;
use App\Http\Input;
use App\Http\LocalUrl;
use App\Imap\ImapClient;
use App\Imap\SearchCriteria;
use App\Mail\FolderView;
use App\Mail\FollowUps;
use App\Mail\MailboxReader;
use App\Mail\MailboxWriter;
use App\Mail\MessageSummary;
use App\Mail\MessageView;
use App\Mail\Outcome;
use App\Mail\SearchQuery;
use App\Mail\Snoozer;
use App\Repository\ContactRepository;
use App\Repository\LabelRepository;
use App\Repository\SnoozeRepository;
use App\Repository\UserSettingsRepository;
use App\Schedule\Scheduler;
use App\Security\MailUser;
use App\Security\ScannerUnavailable;
use App\Security\VirusScanner;
use App\Server\MailServerAgent;
use App\Twig\MailExtension;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\DependencyInjection\Attribute\Autowire;
use Symfony\Component\HttpClient\NoPrivateNetworkHttpClient;
use Symfony\Component\HttpFoundation\BinaryFileResponse;
use Symfony\Component\HttpFoundation\HeaderUtils;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\RedirectResponse;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\HttpKernel\Exception\BadRequestHttpException;
use Symfony\Component\HttpKernel\Exception\NotFoundHttpException;
use Symfony\Component\RateLimiter\RateLimiterFactoryInterface;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Routing\Requirement\Requirement;
use Symfony\Contracts\HttpClient\HttpClientInterface;
use Symfony\Contracts\Translation\TranslatorInterface;

use function Symfony\Component\Translation\t;

final class MailboxController extends AbstractController
{
    public function __construct(
        private readonly MailboxReader $reader,
        private readonly MailboxWriter $writer,
        private readonly LabelRepository $labels,
        private readonly UserSettingsRepository $settings,
        private readonly Features $features,
        private readonly Scheduler $scheduler,
        private readonly Snoozer $snoozer,
        private readonly Composer $composer,
        private readonly SnoozeRepository $snoozes,
        private readonly VirusScanner $scanner,
        private readonly FollowUps $followUps,
    ) {
    }

    #[Route('/mail', name: 'app_mailbox', methods: ['GET'])]
    public function index(): RedirectResponse
    {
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
    #[Route('/welcome-done', name: 'app_welcome_done', methods: ['POST'])]
    public function welcomeDone(Request $request): RedirectResponse
    {
        if ($this->isCsrfTokenValid('mail-action', $request->getPayload()->getString('_token'))) {
            $settings = $this->settings->forAddress($this->owner());
            $settings->welcomed = true;
            $this->settings->save($settings);
        }

        return $this->redirectToRoute('app_mailbox', status: Response::HTTP_SEE_OTHER);
    }

    #[Route('/page-size', name: 'app_page_size', methods: ['POST'])]
    public function pageSize(Request $request): RedirectResponse
    {
        if (!$this->isCsrfTokenValid('mail-action', $request->getPayload()->getString('_token'))) {
            throw new BadRequestHttpException('Invalid CSRF token.');
        }
        $size = Input::int($request->getPayload(), 'size');
        if (\in_array($size, UserSettings::PAGE_SIZES, true)) {
            $settings = $this->settings->forAddress($this->owner());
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
        if ($folder->isInbox()) {
            $this->snoozer->wake();
            $this->followUps->check();
        }
        $filter = \in_array($request->query->getString('filter'), ['unread', 'starred', 'people'], true) ? $request->query->getString('filter') : 'all';
        $criteria = $this->listCriteria($query, $filter);
        $settings = $this->settings->forAddress($this->owner());
        // A search shows the messages it found, not whole conversations.
        $conversations = $query->isEmpty() && 'all' === $filter && !$folder->is('\\Drafts')
            && $settings->conversationView;

        return [
            'view' => 'folder',
            'title' => $folder->isInbox() ? 'folder.Inbox' : (null !== $folder->specialUse ? 'folder.'.ltrim($folder->specialUse, '\\') : $folder->name),
            'current' => $folder,
            'query' => $query->raw,
            'unknown' => $query->unknown(),
            'filter' => $filter,
            'page' => $this->reader->page($folder->path, Input::int($request->query, 'page', 1), $criteria, $conversations, $settings->pageSize),
            'conversations' => $conversations,
            'until' => Snoozer::FOLDER === $folder->path ? $this->snoozes->untilByUid($this->owner()) : [],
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
            'unknown' => $query->unknown(),
            'page' => $this->reader->searchEverywhere($this->criteria($query)),
            'route' => ['app_search', ['q' => $query->raw]],
        ]);
    }

    /** Keeps a search in the side bar, or takes it away. */
    #[Route('/search/keep', name: 'app_search_keep', methods: ['POST'])]
    public function keepSearch(Request $request): Response
    {
        $payload = $request->getPayload();
        $query = SearchQuery::parse($payload->getString('q'));
        if (!$this->isCsrfTokenValid('mail-action', $payload->getString('_token')) || $query->isEmpty()) {
            throw new BadRequestHttpException('Nothing to keep.');
        }
        $settings = $this->settings->forAddress($this->owner());
        $kept = $settings->toggleSearch($query->raw);
        $settings->touch();
        $this->settings->save($settings);
        $this->addFlash('done', $kept ? t('Search kept in the side bar') : t('Search taken out of the side bar'));

        return $this->redirectToRoute('app_search', ['q' => $query->raw], Response::HTTP_SEE_OTHER);
    }

    #[Route('/message/{uid}/{path}', name: 'app_message', requirements: ['uid' => '\d+', 'path' => Requirement::CATCH_ALL], methods: ['GET'])]
    public function message(int $uid, string $path, Request $request): Response
    {
        $settings = $this->settings->forAddress($this->owner());
        try {
            [$message, $showImages] = $this->open($path, $uid, $request, $settings, 'always' === $settings->markAsRead && !self::isPrefetch($request));
        } catch (\InvalidArgumentException $e) {
            // Moved or deleted meanwhile: its folder rather than an error.
            if (null === $this->reader->folder($path)) {
                throw new NotFoundHttpException($e->getMessage(), $e);
            }
            if ('reader' === $request->headers->get('Turbo-Frame')) {
                return $this->render('mailbox/_reader.html.twig', ['message' => null, 'current' => $this->reader->folder($path), 'gone' => true]);
            }
            $this->addFlash('error', 'This message was moved or deleted.');

            return $this->redirectToRoute('app_folder', ['path' => $path]);
        }
        $conversation = $settings->conversationView ? $this->reader->conversation($path, $message) : [];
        // Opening a conversation reads all of it.
        if ('always' === $settings->markAsRead && !self::isPrefetch($request)) {
            $unread = array_filter($conversation, static fn (MessageSummary $m): bool => !$m->seen && $m->folder === $path && $m->uid !== $uid);
            $this->reader->markSeen($path, array_map(static fn (MessageSummary $m): int => $m->uid, array_values($unread)));
        }
        $folder = $this->reader->folder($path);
        $threadUids = array_values(array_unique([$uid, ...array_map(static fn (MessageSummary $m): int => $m->uid, array_filter($conversation, static fn (MessageSummary $m): bool => $m->folder === $path))]));

        $context = ['thread_uids' => $threadUids, 'message' => $message, 'folder' => $folder, 'folders' => $this->reader->folders(), 'show_images' => $showImages, 'conversation' => $conversation, 'pending' => $this->composer->pendingReply((string) $message->messageId), 'moments' => $this->features->isOn(Feature::Snooze, $this->user()->getAddress()) ? $this->scheduler->suggestions() : []];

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
        $settings = $this->settings->forAddress($this->owner());
        try {
            [$message, $showImages] = $this->open($path, $uid, $request, $settings, 'always' === $settings->markAsRead && !self::isPrefetch($request));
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
        if (null !== $blocked = $this->blocked($file['content'])) {
            return $blocked;
        }
        // Only images, PDFs and plain text may open in the browser, under a
        // policy that forbids scripts; anything else is a download, never
        // rendered on this origin.
        if ('message/rfc822' === $file['mimeType'] && $request->query->getBoolean('view')) {
            return $this->attachedMessage($file['content'], $request);
        }
        $text = self::isText($file['mimeType'], $file['filename']);
        $previewable = $text || \in_array($file['mimeType'], ['image/png', 'image/jpeg', 'image/gif', 'image/webp', 'application/pdf'], true);
        $inline = $previewable && $request->query->getBoolean('view');
        $content = $file['content'];
        if ($inline && $text && !mb_check_encoding($content, 'UTF-8')) {
            $content = mb_convert_encoding($content, 'UTF-8', 'Windows-1252');
        }

        return new Response($content, 200, [
            'Content-Type' => !$previewable ? 'application/octet-stream' : ($text ? ($inline ? 'text/plain; charset=utf-8' : 'text/plain') : $file['mimeType']),
            'Content-Disposition' => HeaderUtils::makeDisposition($inline ? HeaderUtils::DISPOSITION_INLINE : HeaderUtils::DISPOSITION_ATTACHMENT, $file['filename'], self::asciiName($file['filename'])),
            'Content-Security-Policy' => "default-src 'none'; img-src 'self' data:; object-src 'self'; style-src 'unsafe-inline'; sandbox",
            'X-Content-Type-Options' => 'nosniff',
            'Cache-Control' => 'private, max-age=3600',
        ]);
    }

    /**
     * The page shown instead of a file in which the scanner found malware, or
     * that it could not check: never the file itself.
     */
    private function blocked(string $bytes): ?Response
    {
        try {
            $virus = $this->scanner->scan($bytes);
        } catch (ScannerUnavailable) {
            return $this->render('mailbox/blocked.html.twig', ['virus' => null], new Response(status: Response::HTTP_SERVICE_UNAVAILABLE, headers: ['Retry-After' => '60', 'Cache-Control' => 'no-store']));
        }

        return null === $virus ? null : $this->render('mailbox/blocked.html.twig', ['virus' => $virus], new Response(status: Response::HTTP_FORBIDDEN, headers: ['Cache-Control' => 'no-store']));
    }

    /** A forwarded message, opened on its own page: headers, then its body made safe. */
    private function attachedMessage(string $raw, Request $request): Response
    {
        // Shown in the page's viewer, it takes the theme's colours (only plain hex values).
        $colours = [];
        foreach (['bg', 'fg', 'line', 'muted', 'link'] as $key) {
            $value = $request->query->getString($key);
            if (1 === preg_match('/^[0-9a-f]{6}$/i', $value)) {
                $colours[$key] = '#'.$value;
            }
        }
        $response = $this->render('mailbox/attached.html.twig', ['message' => $this->reader->attached($raw), 'colours' => $colours]);
        $response->headers->add([
            'Content-Security-Policy' => "default-src 'none'; style-src 'unsafe-inline'; img-src data:; font-src 'none'; form-action 'none'; base-uri 'none'; frame-ancestors 'self'; sandbox allow-popups allow-popups-to-escape-sandbox",
            'X-Content-Type-Options' => 'nosniff',
            'Referrer-Policy' => 'no-referrer',
            'Cache-Control' => 'private, no-store',
        ]);

        return $response;
    }

    /** A text file read as such: never HTML, SVG or anything a browser would run. */
    public static function isText(string $mimeType, string $filename): bool
    {
        return \in_array(strtolower($mimeType), ['text/plain', 'text/csv', 'text/x-log', 'text/markdown'], true)
            || ('application/octet-stream' === $mimeType && 1 === preg_match('/\\.(txt|log|csv|md)$/i', $filename));
    }

    /** Every attachment of a message in one .zip file. */
    #[Route('/attachments/{uid}/{path}', name: 'app_attachments_zip', requirements: ['uid' => '\d+', 'path' => Requirement::CATCH_ALL], methods: ['GET'])]
    public function attachmentsZip(int $uid, string $path): Response
    {
        try {
            $message = $this->reader->message($path, $uid, false, false);
        } catch (\InvalidArgumentException $e) {
            throw new NotFoundHttpException($e->getMessage(), $e);
        }
        $file = tempnam(sys_get_temp_dir(), 'attachments');
        $zip = new \ZipArchive();
        if (false === $file || [] === $message->attachments || true !== $zip->open($file, \ZipArchive::OVERWRITE)) {
            throw new NotFoundHttpException('No attachments.');
        }
        $names = [];
        try {
            $this->zipAttachments($zip, $path, $uid, $message->attachments, $names);
        } catch (\Throwable $e) {
            $zip->close();
            @unlink($file);
            throw $e instanceof \InvalidArgumentException ? new NotFoundHttpException($e->getMessage(), $e) : $e;
        }
        $zip->close();
        $title = trim((string) preg_replace('/[^\p{L}\p{N}]+/u', '-', mb_substr($message->subject, 0, 60)), '-') ?: 'attachments';

        $response = new BinaryFileResponse($file, 200, ['Content-Type' => 'application/zip', 'Cache-Control' => 'private, no-store', 'X-Content-Type-Options' => 'nosniff']);
        $response->setContentDisposition(HeaderUtils::DISPOSITION_ATTACHMENT, $title.'.zip', 'attachments.zip');
        $response->deleteFileAfterSend();

        return $response;
    }

    /**
     * @param list<\App\Mail\Attachment> $attachments
     * @param array<string, true>        $names
     */
    private function zipAttachments(\ZipArchive $zip, string $path, int $uid, array $attachments, array &$names): void
    {
        foreach ($attachments as $attachment) {
            $content = $this->reader->attachment($path, $uid, $attachment->index);
            // A file with malware, or one the scanner could not check, stays out of the archive.
            try {
                if (null !== $this->scanner->scan($content['content'])) {
                    continue;
                }
            } catch (ScannerUnavailable) {
                continue;
            }
            // One name each, and never a path: "../x" or "a/b" stay in the archive's root.
            $name = trim((string) preg_replace('~[\x00-\x1f\x7f/\\\\:]+~u', '_', $content['filename']), ' .') ?: 'attachment';
            $base = pathinfo($name, \PATHINFO_FILENAME);
            $extension = pathinfo($name, \PATHINFO_EXTENSION);
            for ($n = 2; isset($names[mb_strtolower($name)]); ++$n) {
                $name = $base.' ('.$n.')'.('' === $extension ? '' : '.'.$extension);
            }
            $names[mb_strtolower($name)] = true;
            $zip->addFromString($name, $content['content']);
        }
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
        $settings = $this->settings->forAddress($this->owner());
        try {
            [$message, $images] = $this->open($path, $uid, $request, $settings, false);
        } catch (\InvalidArgumentException $e) {
            throw new NotFoundHttpException($e->getMessage(), $e);
        }
        $zoom = ['small' => '0.93', 'large' => '1.12', 'larger' => '1.25'][$settings->getTextSize()] ?? null;
        $response = $this->render('mailbox/_mail_document.html.twig', ['body' => $message->html ?? '', 'remote_images' => $images, 'zoom' => $zoom]);
        $response->headers->add([
            'Content-Security-Policy' => \sprintf("default-src 'none'; style-src 'unsafe-inline'; img-src data:%s; form-action 'none'; base-uri 'none'; frame-ancestors 'self'; sandbox allow-same-origin allow-popups allow-popups-to-escape-sandbox", $images ? ' https: http:' : ''),
            'X-Content-Type-Options' => 'nosniff',
            'Referrer-Policy' => 'no-referrer',
            'Cache-Control' => 'private, no-store',
        ]);

        return $response;
    }

    /**
     * A message, with its remote images when asked, always wanted, or sent by
     * someone whose images the reader trusts (and whose origin was proved).
     *
     * @return array{MessageView, bool} the message, and whether its images load
     *
     * @throws \InvalidArgumentException
     */
    private function open(string $path, int $uid, Request $request, UserSettings $settings, bool $markSeen): array
    {
        $images = $request->query->getBoolean('images') || $settings->alwaysShowImages;
        $message = $this->reader->message($path, $uid, $images, $markSeen);
        if (!$images && $message->hasBlockedImages && 'pass' === $message->authentication && $settings->trustsImagesOf($message->sender()?->address)) {
            return [$this->reader->message($path, $uid, true, false), true];
        }

        return [$message, $images];
    }

    /** Images of this sender load from now on. */
    #[Route('/images/trust/{uid}/{path}', name: 'app_images_trust', requirements: ['uid' => '\d+', 'path' => Requirement::CATCH_ALL], methods: ['POST'])]
    public function trustImages(int $uid, string $path, Request $request): Response
    {
        if (!$this->isCsrfTokenValid('mail-action', $request->getPayload()->getString('_token'))) {
            throw new BadRequestHttpException('Invalid CSRF token.');
        }
        try {
            $sender = $this->reader->message($path, $uid, false, false)->sender()?->address;
        } catch (\InvalidArgumentException $e) {
            throw new NotFoundHttpException($e->getMessage(), $e);
        }
        $settings = $this->settings->forAddress($this->owner());
        if (null !== $sender && !$settings->trustsImagesOf($sender)) {
            $settings->imageSenders = \array_slice([...$settings->imageSenders, mb_strtolower($sender)], -UserSettings::IMAGE_SENDERS);
            $settings->touch();
            $this->settings->save($settings);
        }

        return $this->redirectToRoute('app_message_part', ['uid' => $uid, 'path' => $path], Response::HTTP_SEE_OTHER);
    }

    /** The event of an invitation, as a file that calendars open. */
    #[Route('/event/{uid}/{path}', name: 'app_message_event', requirements: ['uid' => '\d+', 'path' => Requirement::CATCH_ALL], methods: ['GET'])]
    public function event(int $uid, string $path): Response
    {
        try {
            $ics = $this->reader->calendar($path, $uid);
        } catch (\InvalidArgumentException $e) {
            throw new NotFoundHttpException($e->getMessage(), $e);
        }
        if (null === $ics) {
            throw new NotFoundHttpException();
        }

        return new Response($ics, 200, [
            'Content-Type' => 'text/calendar; charset=utf-8',
            'Content-Disposition' => HeaderUtils::makeDisposition(HeaderUtils::DISPOSITION_ATTACHMENT, 'invitation.ics'),
            'X-Content-Type-Options' => 'nosniff',
        ]);
    }

    /** Yes, maybe or no to an invitation: the organiser is told, the message remembers. */
    #[Route('/event/{uid}/{answer}/{path}', name: 'app_message_event_answer', requirements: ['uid' => '\d+', 'answer' => 'yes|maybe|no', 'path' => Requirement::CATCH_ALL], methods: ['POST'])]
    public function answerEvent(int $uid, string $answer, string $path, Request $request, InvitationReply $replies, Composer $composer): Response
    {
        if (!$this->isCsrfTokenValid('mail-action', $request->getPayload()->getString('_token'))) {
            throw new BadRequestHttpException('Invalid CSRF token.');
        }
        try {
            $event = $this->reader->message($path, $uid, false, false)->invitation;
        } catch (\InvalidArgumentException $e) {
            throw new NotFoundHttpException($e->getMessage(), $e);
        }
        if (null === $event || !$event->asksAnswer()) {
            throw new NotFoundHttpException();
        }
        $settings = $this->settings->forAddress($this->owner());
        try {
            $composer->sendPrepared($replies->build($event, $answer, $this->user()->mailAddress(), $settings->displayName), $settings);
            $keywords = array_column(InvitationReply::ANSWERS, 1);
            $this->writer->setKeywords($path, $uid, array_values(array_diff($keywords, [InvitationReply::ANSWERS[$answer][1]])), false);
            $this->writer->setKeywords($path, $uid, [InvitationReply::ANSWERS[$answer][1], '\\Answered'], true);
            $this->addFlash('done', t('Your answer was sent to {name}', ['name' => $event->organizerName ?: $event->organizer]));
        } catch (ComposeException $e) {
            $this->addFlash('error', t($e->getMessage(), $e->parameters));
        }

        return $this->redirectToRoute('app_message_part', ['uid' => $uid, 'path' => $path], Response::HTTP_SEE_OTHER);
    }

    /**
     * A read receipt, sent or declined: either way the question is not asked
     * again ($MDNSent, RFC 3503).
     */
    #[Route('/receipt/{uid}/{path}', name: 'app_message_receipt', requirements: ['uid' => '\d+', 'path' => Requirement::CATCH_ALL], methods: ['POST'])]
    public function receipt(int $uid, string $path, Request $request, Composer $composer, TranslatorInterface $translator): Response
    {
        if (!$this->isCsrfTokenValid('mail-action', $request->getPayload()->getString('_token'))) {
            throw new BadRequestHttpException('Invalid CSRF token.');
        }
        try {
            $message = $this->reader->message($path, $uid, false, false);
        } catch (\InvalidArgumentException $e) {
            throw new NotFoundHttpException($e->getMessage(), $e);
        }
        if (null === $message->receiptTo || \in_array('$MDNSent', $message->keywords, true) || !ReadReceipt::trusted($message->authentication, $message->receiptTo, $this->owner())) {
            return $this->redirectToRoute('app_message_part', ['uid' => $uid, 'path' => $path], Response::HTTP_SEE_OTHER);
        }
        if ('send' === $request->getPayload()->getString('do')) {
            $settings = $this->settings->forAddress($this->owner());
            $now = new \DateTimeImmutable();
            try {
                $composer->sendPrepared(ReadReceipt::build(
                    $message->receiptTo,
                    $this->user()->mailAddress(),
                    $translator->trans('Read: {subject}', ['subject' => $message->subject]),
                    $message->messageId,
                    $translator->trans('Your message “{subject}” was opened on {date}.', ['subject' => $message->subject, 'date' => $now]),
                    $now,
                ), $settings);
                $this->addFlash('done', t('Receipt sent'));
            } catch (ComposeException $e) {
                $this->addFlash('error', t($e->getMessage(), $e->parameters));

                return $this->redirectToRoute('app_message_part', ['uid' => $uid, 'path' => $path], Response::HTTP_SEE_OTHER);
            }
        }
        $this->writer->setKeywords($path, $uid, ['$MDNSent'], true);

        return $this->redirectToRoute('app_message_part', ['uid' => $uid, 'path' => $path], Response::HTTP_SEE_OTHER);
    }

    /**
     * Mute: the conversation's new messages go to Archive, already read,
     * sorted by the mail server. Muting also archives what is here.
     */
    #[Route('/mute/{uid}/{path}', name: 'app_message_mute', requirements: ['uid' => '\d+', 'path' => Requirement::CATCH_ALL], methods: ['POST'])]
    public function mute(int $uid, string $path, Request $request, MailServerAgent $agent): Response
    {
        if (!$this->isCsrfTokenValid('mail-action', $request->getPayload()->getString('_token')) || null !== $this->user()->space()) {
            throw new BadRequestHttpException('Not possible here.');
        }
        try {
            $message = $this->reader->message($path, $uid, false, false);
        } catch (\InvalidArgumentException $e) {
            throw new NotFoundHttpException($e->getMessage(), $e);
        }
        $root = $message->references[0] ?? $message->messageId;
        if (null === $root || 1 !== preg_match('/^[^<>\s"\\\\]{3,250}$/', $root)) {
            throw new NotFoundHttpException('This conversation cannot be muted.');
        }
        $settings = $this->settings->forAddress($this->owner());
        if ($settings->isMuted($root)) {
            $settings->mutedThreads = array_values(array_filter($settings->mutedThreads, static fn (array $t): bool => $t['id'] !== $root));
            $done = t('Conversation unmuted');
        } else {
            $settings->mutedThreads = \array_slice([...$settings->mutedThreads, ['id' => $root, 'subject' => mb_substr($message->subject, 0, 200)]], -UserSettings::MUTED_THREADS);
            $done = t('Conversation muted: its new messages go to Archive');
        }
        $settings->touch();
        $this->settings->save($settings);
        $agent->syncUserRules($this->owner());
        $folder = $this->reader->folder($path);
        if (null !== $folder && $folder->isInbox() && $settings->isMuted($root)) {
            $uids = array_values(array_unique([$uid, ...array_map(static fn (MessageSummary $m): int => $m->uid, array_filter($this->reader->conversation($path, $message), static fn (MessageSummary $m): bool => $m->folder === $path))]));
            $this->writer->apply($path, $uids, 'archive');
            $this->addFlash('done', $done);

            return $this->redirectToRoute('app_folder', ['path' => $path], Response::HTTP_SEE_OTHER);
        }
        $this->addFlash('done', $done);

        return $this->redirectToRoute('app_message', ['uid' => $uid, 'path' => $path], Response::HTTP_SEE_OTHER);
    }

    /**
     * One-click unsubscription (RFC 8058): we post the sender's form
     * ourselves, so the reader never visits their site. Only for senders
     * whose domain is proved, never towards a private network.
     */
    #[Route('/unsubscribe/{uid}/{path}', name: 'app_message_unsubscribe', requirements: ['uid' => '\d+', 'path' => Requirement::CATCH_ALL], methods: ['POST'])]
    public function unsubscribe(int $uid, string $path, Request $request, HttpClientInterface $http, #[Autowire(env: 'bool:MAILBOX_ALLOW_PRIVATE_SERVERS')] bool $allowPrivate, RateLimiterFactoryInterface $unsubscribeLimiter): Response
    {
        if (!$this->isCsrfTokenValid('mail-action', $request->getPayload()->getString('_token'))) {
            throw new BadRequestHttpException('Invalid CSRF token.');
        }
        try {
            $message = $this->reader->message($path, $uid, false, false);
        } catch (\InvalidArgumentException $e) {
            throw new NotFoundHttpException($e->getMessage(), $e);
        }
        if (!$message->oneClickUnsubscribe || 'pass' !== $message->authentication || null === $message->unsubscribe) {
            throw new NotFoundHttpException();
        }
        $back = $this->redirectToRoute('app_message_part', ['uid' => $uid, 'path' => $path], Response::HTTP_SEE_OTHER);
        if (!$unsubscribeLimiter->create($this->owner())->consume()->isAccepted()) {
            $this->addFlash('error', t('Too many attempts. Try again in a moment.'));

            return $back;
        }
        $client = $allowPrivate ? $http : new NoPrivateNetworkHttpClient($http);
        $sender = $message->sender()?->name ?: $message->sender()->address ?? '';
        try {
            $status = $client->request('POST', $message->unsubscribe, [
                'body' => 'List-Unsubscribe=One-Click',
                'headers' => ['Content-Type' => 'application/x-www-form-urlencoded'],
                'max_redirects' => 0,
                'timeout' => 10,
                'max_duration' => 15,
            ])->getStatusCode();
        } catch (\Throwable) {
            $status = 0;
        }
        if ($status >= 200 && $status < 300) {
            $this->writer->setKeywords($path, $uid, ['$unsubscribed'], true);
            $this->addFlash('done', t('Unsubscribed from {name}', ['name' => $sender]));
        } else {
            $this->writer->setKeywords($path, $uid, ['$unsubscribe_failed'], true);
            $this->addFlash('error', t('{name} did not take the unsubscription. Use the link of their page instead.', ['name' => $sender]));
        }

        return $back;
    }

    #[Route('/source/{uid}/{path}', name: 'app_message_source', requirements: ['uid' => '\d+', 'path' => Requirement::CATCH_ALL], methods: ['GET'])]
    public function source(int $uid, string $path, Request $request): Response
    {
        try {
            $source = $this->reader->source($path, $uid);
        } catch (\InvalidArgumentException $e) {
            throw new NotFoundHttpException($e->getMessage(), $e);
        }
        // Kept as a file: opened by any mail program, or imported elsewhere.
        if ($request->query->getBoolean('download')) {
            $subject = $this->reader->message($path, $uid, false, false)->subject;
            $name = trim((string) preg_replace(['/[^\p{L}\p{N} ._-]+/u', '/ {2,}/'], ' ', mb_substr($subject, 0, 80))) ?: 'message';

            return new Response($source, 200, [
                'Content-Type' => 'message/rfc822',
                'Content-Disposition' => HeaderUtils::makeDisposition(HeaderUtils::DISPOSITION_ATTACHMENT, $name.'.eml', self::asciiName($name.'.eml')),
                'Content-Security-Policy' => "default-src 'none'; sandbox",
                'X-Content-Type-Options' => 'nosniff',
            ]);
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
        $opened = Input::int($payload, 'opened') ?: ($uids[0] ?? 0);
        $moves = \in_array($action, ['archive', 'trash', 'junk', 'not-junk', 'delete', 'move', 'restore'], true);
        $moves = $moves || '' !== $payload->getString('snooze').$payload->getString('snooze_go');
        $next = $fromReader && $moves ? $this->neighbour($path, $uids) : null;

        try {
            $snooze = $payload->getString('snooze') ?: ('' !== $payload->getString('snooze_go') ? $payload->getString('snooze_at') : '');
            $done = '' !== $snooze ? $this->snooze($path, $uids, $snooze) : ('all' === $payload->getString('scope')
                ? $this->writer->applyToAll($path, $this->listCriteria(SearchQuery::parse($payload->getString('q')), $payload->getString('filter')), $action, $target)
                : $this->writer->apply($path, $uids, $action, $target));
            $this->addFlash('done', match (true) {
                'move_back' === $payload->getString('then') => t('Undone'),
                $done->canUndo() => $done,
                default => $done->message,
            });
        } catch (\InvalidArgumentException|ComposeException $e) {
            $this->addFlash('error', $e->getMessage());
        }

        $back = $payload->getString('back');
        if (null !== $next) {
            return $this->redirectToRoute('app_message', ['uid' => $next, 'path' => $path], Response::HTTP_SEE_OTHER);
        }
        if ($fromReader && !$moves && 'unread' !== $action) {
            return $this->redirectToRoute('app_message', ['uid' => $opened, 'path' => $path], Response::HTTP_SEE_OTHER);
        }

        // Back to an opened message, it would be marked as read again.
        if ('unread' === $action && str_contains($back, '/message/')) {
            $back = '';
        }

        return $this->redirect(LocalUrl::check($back) ?? $this->generateUrl('app_folder', ['path' => $path]), Response::HTTP_SEE_OTHER);
    }

    /** The same on lines of several folders: starred, a label, a search. */
    #[Route('/actions-many', name: 'app_message_actions', methods: ['POST'], priority: 2)]
    public function actions(Request $request): RedirectResponse
    {
        $payload = $request->getPayload();
        if (!$this->isCsrfTokenValid('mail-action', $payload->getString('_token'))) {
            throw new BadRequestHttpException('Invalid CSRF token.');
        }
        [$action, $target] = [$payload->getString('action'), null];
        foreach (['move_to' => 'move', 'label_add' => 'label', 'label_remove' => 'unlabel'] as $field => $menuAction) {
            if ('' !== $payload->getString($field)) {
                [$action, $target] = [$menuAction, $payload->getString($field)];
            }
        }
        $groups = [];
        foreach (array_filter($payload->all('uids'), is_string(...)) as $line) {
            if (1 === preg_match('/^(\d+(?:,\d+)*)\|(.+)$/', $line, $m)) {
                $groups[$m[2]] = [...($groups[$m[2]] ?? []), ...array_map(intval(...), explode(',', $m[1]))];
            }
        }
        $count = 0;
        $error = null;
        foreach ($groups as $path => $uids) {
            try {
                $this->writer->apply((string) $path, $uids, $action, $target);
                $count += \count($uids);
            } catch (\InvalidArgumentException $e) {
                $error = $e->getMessage();
            }
        }
        if ($count > 0) {
            $this->addFlash('done', t('done.changed', ['n' => $count]));
        }
        if (null !== $error) {
            $this->addFlash('error', $error);
        }

        return $this->redirect(LocalUrl::check($payload->getString('back')) ?? $this->generateUrl('app_mailbox'), Response::HTTP_SEE_OTHER);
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
    public function live(Request $request, ContactRepository $contacts): JsonResponse
    {
        $woken = $this->snoozer->wake() + $this->followUps->check();
        $counts = [];
        $inbox = null;
        foreach ($this->reader->folders() as $folder) {
            $counts[MailExtension::domId('count', $folder->path)] = $folder->is('\\Drafts') ? $folder->total : ($folder->is('\\Sent') || $folder->is('\\Trash') ? 0 : $folder->unseen);
            $inbox ??= $folder->isInbox() ? $folder : null;
        }
        // The client sends the last UID it knows; without one it only learns it.
        $since = Input::int($request->query, 'since');
        [$last, $new] = $this->reader->arrivals($since);
        $known = [] === $new ? [] : array_flip(array_map(static fn (Contact $c): string => mb_strtolower($c->address), $contacts->forOwner($this->owner())));

        return new JsonResponse([
            'counts' => $counts,
            'unseen' => $inbox->unseen ?? 0,
            'last' => $last,
            'woken' => $woken,
            'new' => array_map(static fn (MessageSummary $m) => ['uid' => $m->uid, 'from' => $m->from->label(), 'subject' => $m->subject, 'known' => isset($known[mb_strtolower($m->from->address)])], $new),
        ], headers: ['Cache-Control' => 'no-store']);
    }

    #[Route('/empty/{path}', name: 'app_folder_empty', requirements: ['path' => Requirement::CATCH_ALL], methods: ['POST'])]
    public function emptyFolder(string $path, Request $request): RedirectResponse
    {
        if (!$this->isCsrfTokenValid('mail-action', $request->getPayload()->getString('_token'))) {
            throw new BadRequestHttpException('Invalid CSRF token.');
        }
        $folder = $this->reader->folder($path);
        if (null !== $folder && $folder->is('\\Junk')) {
            // From Junk, everything goes to Trash first.
            try {
                $this->addFlash('done', $this->writer->applyToAll($path, SearchCriteria::all(), 'trash'));
            } catch (\InvalidArgumentException $e) {
                $this->addFlash('error', $e->getMessage());
            }

            return $this->redirectToRoute('app_folder', ['path' => $path], Response::HTTP_SEE_OTHER);
        }
        if (null === $folder || !$folder->is('\\Trash')) {
            throw new BadRequestHttpException('Only Trash can be emptied.');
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
        $context['moments'] = $this->features->isOn(Feature::Snooze, $this->user()->getAddress()) ? $this->scheduler->suggestions() : [];
        $context['quota'] = $this->reader->quota();

        return $this->render('mailbox/index.html.twig', $context);
    }

    private function listCriteria(SearchQuery $query, string $filter): SearchCriteria
    {
        $criteria = $this->criteria($query);

        return match ($filter) {
            'unread' => $criteria->flag('UNSEEN'),
            'starred' => $criteria->flag('FLAGGED'),
            // Written by someone: no newsletter, mailing, notification or robot.
            'people' => $criteria
                ->with(SearchCriteria::all()->header('List-Unsubscribe', ''), true)
                ->with(SearchCriteria::all()->header('List-Id', ''), true)
                ->with(SearchCriteria::all()->header('Precedence', 'bulk'), true)
                ->with(SearchCriteria::all()->header('Auto-Submitted', 'auto-'), true)
                ->with(SearchCriteria::all()->text('FROM', 'noreply'), true)
                ->with(SearchCriteria::all()->text('FROM', 'no-reply'), true)
                ->with(SearchCriteria::all()->text('FROM', 'newsletter'), true)
                ->with(SearchCriteria::all()->text('FROM', 'notification'), true)
                ->with(SearchCriteria::all()->text('FROM', 'mailer-daemon'), true),
            default => $criteria,
        };
    }

    private function criteria(SearchQuery $query): SearchCriteria
    {
        $address = $this->owner();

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
            $page = $this->reader->page($path, 1, null, $this->settings->forAddress($this->owner())->conversationView);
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

    /** A browser getting ahead of a click that may never come. */
    private static function isPrefetch(Request $request): bool
    {
        return str_contains($request->headers->get('Sec-Purpose', '').$request->headers->get('X-Sec-Purpose', '').$request->headers->get('Purpose', ''), 'prefetch');
    }

    /**
     * @param list<int> $uids
     */
    private function snooze(string $path, array $uids, string $until): Outcome
    {
        if (!$this->features->isOn(Feature::Snooze, $this->user()->getAddress()) || Snoozer::FOLDER === $path || true !== $this->reader->folder($path)?->allows('move')) {
            throw new \InvalidArgumentException('This is not possible in this folder.');
        }

        return $this->snoozer->snooze($path, $uids, $until);
    }

    private function user(): MailUser
    {
        $user = $this->getUser();
        \assert($user instanceof MailUser);

        return $user;
    }

    private function ownLabel(int $id): Label
    {
        $label = $this->labels->find($id);
        if (null === $label || $label->owner !== mb_strtolower($this->owner())) {
            throw new NotFoundHttpException();
        }

        return $label;
    }

    /** Owner of what is shown: the account, or the space being used. */
    private function owner(): string
    {
        $user = $this->getUser();
        \assert($user instanceof MailUser);

        return $user->dataKey();
    }

    private static function asciiName(string $name): string
    {
        $ascii = preg_replace('/[^\x20-\x7e]/', '_', $name) ?? 'attachment';

        return str_replace(['"', '%', '/', '\\'], '_', $ascii);
    }
}
