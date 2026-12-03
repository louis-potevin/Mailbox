<?php

declare(strict_types=1);

namespace App\Controller;

use App\Billing\Plans;
use App\Entity\BlockedSender;
use App\Entity\CustomTheme;
use App\Entity\Label;
use App\Entity\MailFilter;
use App\Entity\UserSettings;
use App\Http\Input;
use App\Http\LocalUrl;
use App\Mail\FilterRunner;
use App\Mail\MailboxReader;
use App\Mail\MailboxWriter;
use App\Repository\BlockedSenderRepository;
use App\Repository\CustomThemeRepository;
use App\Repository\LabelRepository;
use App\Repository\MailFilterRepository;
use App\Repository\UserSettingsRepository;
use App\Security\MailUser;
use App\Server\MailServerAgent;
use App\Theme\BuiltinThemes;
use App\Theme\Scheme;
use App\Theme\Theme;
use App\Theme\ThemeCatalog;
use App\Theme\Token;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\RedirectResponse;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\HttpKernel\Exception\BadRequestHttpException;
use Symfony\Component\HttpKernel\Exception\NotFoundHttpException;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Validator\Validator\ValidatorInterface;
use Symfony\Contracts\Translation\TranslatorInterface;

use function Symfony\Component\Translation\t;

/**
 * Every personal setting, one section per page. Each form posts back to its
 * page with a CSRF token; changes are validated before they are saved.
 */
#[Route('/settings')]
final class SettingsController extends AbstractController
{
    public function __construct(
        private readonly UserSettingsRepository $settings,
        private readonly ThemeCatalog $themes,
        private readonly CustomThemeRepository $customThemes,
        private readonly LabelRepository $labels,
        private readonly BlockedSenderRepository $blocked,
        private readonly MailFilterRepository $filters,
        private readonly MailboxReader $reader,
        private readonly MailboxWriter $writer,
        private readonly ValidatorInterface $validator,
        private readonly MailServerAgent $agent,
        private readonly Plans $plans,
    ) {
    }

    #[Route('', name: 'app_settings', methods: ['GET'])]
    public function index(): RedirectResponse
    {
        return $this->redirectToRoute('app_settings_appearance');
    }

    // ---- Appearance ------------------------------------------------------------

    #[Route('/appearance', name: 'app_settings_appearance', methods: ['GET', 'POST'])]
    public function appearance(Request $request): Response
    {
        $address = $this->owner();
        $settings = $this->settings->forAddress($address);

        if ($request->isMethod('POST')) {
            $this->checkToken($request);
            $payload = $request->getPayload();
            $available = $this->themes->available($address);
            $settings->setColorMode($payload->getString('color_mode', $settings->getColorMode()));
            $settings->setDensity($payload->getString('density', $settings->getDensity()));
            $settings->setTextSize($payload->getString('text_size', $settings->getTextSize()));
            $settings->setReadingPane($payload->getString('reading_pane', $settings->getReadingPane()));
            if ($payload->has('seasonal_sent')) {
                $settings->seasonalDecor = $payload->getBoolean('seasonal_decor');
            }
            // A theme must exist for this user and match the slot's scheme.
            foreach (['light_theme' => Scheme::Light, 'dark_theme' => Scheme::Dark] as $field => $scheme) {
                $id = $payload->getString($field);
                if ('' === $id) {
                    continue;
                }
                if (!isset($available[$id]) || $available[$id]->scheme !== $scheme) {
                    throw new BadRequestHttpException(\sprintf('Unknown %s theme "%s".', $scheme->value, $id));
                }
                Scheme::Light === $scheme ? $settings->setLightTheme($id) : $settings->setDarkTheme($id);
            }
            $this->settings->save($settings);
            $this->addFlash('saved', 'Appearance saved');

            return $this->redirectToRoute('app_settings_appearance', status: Response::HTTP_SEE_OTHER);
        }

        $available = $this->themes->available($address);

        return $this->section('appearance', [
            'light_themes' => array_filter($available, static fn (Theme $t): bool => Scheme::Light === $t->scheme),
            'dark_themes' => array_filter($available, static fn (Theme $t): bool => Scheme::Dark === $t->scheme),
            'own_themes' => array_filter($this->customThemes->availableTo($address), static fn (CustomTheme $t): bool => $t->getOwner() === mb_strtolower($address)),
        ]);
    }

    // ---- Custom themes -----------------------------------------------------------

    #[Route('/themes/new', name: 'app_settings_theme_new', methods: ['GET'])]
    #[Route('/themes/{id}', name: 'app_settings_theme_edit', requirements: ['id' => '\d+'], methods: ['GET'])]
    public function theme(Request $request, TranslatorInterface $translator, ?int $id = null): Response
    {
        $theme = null === $id ? null : $this->ownTheme($id);
        $scheme = $theme?->getScheme() ?? Scheme::tryFrom($request->query->getString('scheme')) ?? Scheme::Light;
        // Start from a built-in theme (or the edited one).
        $base = BuiltinThemes::all()[$request->query->getString('from')] ?? BuiltinThemes::all()[Scheme::Light === $scheme ? BuiltinThemes::DEFAULT_LIGHT : BuiltinThemes::DEFAULT_DARK];
        $values = [];
        foreach (Token::cases() as $token) {
            $values[$token->value] = $theme?->toTheme()->value($token) ?? $base->value($token);
        }

        return $this->section('themes', [
            'theme' => $theme,
            'scheme' => $scheme,
            'name' => $theme?->getName() ?? $translator->trans('{name} (copy)', ['name' => $translator->trans($base->name)]),
            'values' => $values,
            'tokens' => Token::cases(),
            'builtins' => array_filter(BuiltinThemes::all(), static fn (Theme $t): bool => $t->scheme === $scheme),
            'errors' => [],
        ]);
    }

    #[Route('/themes', name: 'app_settings_theme_save', methods: ['POST'])]
    public function saveTheme(Request $request): Response
    {
        $this->checkToken($request);
        $payload = $request->getPayload();
        $address = $this->owner();
        $id = Input::int($payload, 'id');
        $theme = $id > 0 ? $this->ownTheme($id) : null;
        $scheme = Scheme::tryFrom($payload->getString('scheme')) ?? throw new BadRequestHttpException('Unknown scheme.');
        $tokens = [];
        $errors = [];
        foreach (Token::cases() as $token) {
            $raw = $payload->getString('token_'.str_replace('-', '_', $token->value));
            $normalized = $token->normalize($raw);
            if (null === $normalized) {
                $errors[$token->value] = $token->isColor()
                    ? t('“{value}” is not a colour: write it like #3b6fd6.', ['value' => mb_substr($raw, 0, 40)])
                    : t('“{value}” is not a valid value.', ['value' => mb_substr($raw, 0, 40)]);
                $tokens[$token->value] = $raw;
            } else {
                $tokens[$token->value] = $normalized;
            }
        }
        $name = trim($payload->getString('name'));
        if ('' === $name) {
            $errors['name'] = 'Give the theme a name.';
        }
        if ([] !== $errors) {
            return $this->section('themes', [
                'theme' => $theme, 'scheme' => $scheme, 'name' => $name, 'values' => $tokens, 'tokens' => Token::cases(),
                'builtins' => array_filter(BuiltinThemes::all(), static fn (Theme $t): bool => $t->scheme === $scheme), 'errors' => $errors,
            ], Response::HTTP_UNPROCESSABLE_ENTITY);
        }
        if (null === $theme) {
            $theme = new CustomTheme($name, $scheme, $tokens, $address);
        } else {
            $theme->update($name, $scheme, $tokens);
        }
        $this->customThemes->save($theme);

        // Use it right away.
        $settings = $this->settings->forAddress($address);
        Scheme::Light === $scheme ? $settings->setLightTheme($theme->themeId()) : $settings->setDarkTheme($theme->themeId());
        if ('system' !== $settings->getColorMode()) {
            $settings->setColorMode($scheme->value);
        }
        $this->settings->save($settings);
        $this->addFlash('saved', t('Theme “{name}” saved and applied', ['name' => $theme->getName()]));

        return $this->redirectToRoute('app_settings_theme_edit', ['id' => $theme->getId()], Response::HTTP_SEE_OTHER);
    }

    #[Route('/themes/{id}/delete', name: 'app_settings_theme_delete', requirements: ['id' => '\d+'], methods: ['POST'])]
    public function deleteTheme(int $id, Request $request): RedirectResponse
    {
        $this->checkToken($request);
        $theme = $this->ownTheme($id);
        // A theme in use gives way to the usual one, so a theme stays chosen.
        $settings = $this->settings->forAddress($this->owner());
        if ($settings->getLightTheme() === $theme->themeId()) {
            $settings->setLightTheme(BuiltinThemes::DEFAULT_LIGHT);
        }
        if ($settings->getDarkTheme() === $theme->themeId()) {
            $settings->setDarkTheme(BuiltinThemes::DEFAULT_DARK);
        }
        $this->settings->save($settings);
        $this->customThemes->remove($theme);
        $this->addFlash('done', 'Theme deleted');

        return $this->redirectToRoute('app_settings_appearance', status: Response::HTTP_SEE_OTHER);
    }

    #[Route('/themes/{id}/export', name: 'app_settings_theme_export', requirements: ['id' => '\d+'], methods: ['GET'])]
    public function exportTheme(int $id): Response
    {
        $theme = $this->ownTheme($id);
        $json = json_encode(['name' => $theme->getName(), 'scheme' => $theme->getScheme()->value, 'tokens' => $theme->getTokens()], \JSON_PRETTY_PRINT | \JSON_UNESCAPED_SLASHES | \JSON_UNESCAPED_UNICODE);
        $response = new Response((string) $json, 200, ['Content-Type' => 'application/json']);
        $response->headers->set('Content-Disposition', $response->headers->makeDisposition('attachment', 'theme-'.$theme->getId().'.json'));

        return $response;
    }

    #[Route('/themes/import', name: 'app_settings_theme_import', methods: ['POST'])]
    public function importTheme(Request $request): RedirectResponse
    {
        $this->checkToken($request);
        $file = $request->files->get('file');
        $data = null;
        if (null !== $file && $file->getSize() < 64 * 1024) {
            $data = json_decode((string) file_get_contents($file->getPathname()), true);
        }
        $scheme = \is_array($data) ? Scheme::tryFrom((string) ($data['scheme'] ?? '')) : null;
        if (null === $scheme || !\is_array($data['tokens'] ?? null)) {
            $this->addFlash('error', 'This file is not a Mailbox theme.');

            return $this->redirectToRoute('app_settings_appearance', status: Response::HTTP_SEE_OTHER);
        }
        $tokens = [];
        foreach (Token::cases() as $token) {
            $value = $token->normalize((string) ($data['tokens'][$token->value] ?? ''));
            if (null !== $value) {
                $tokens[$token->value] = $value;
            }
        }
        $theme = new CustomTheme((string) ($data['name'] ?? 'Imported theme'), $scheme, $tokens, $this->owner());
        $this->customThemes->save($theme);
        $this->addFlash('saved', 'Theme imported');

        return $this->redirectToRoute('app_settings_theme_edit', ['id' => $theme->getId()], Response::HTTP_SEE_OTHER);
    }

    // ---- Account -------------------------------------------------------------------

    #[Route('/account', name: 'app_settings_account', methods: ['GET', 'POST'])]
    public function account(Request $request): Response
    {
        $settings = $this->settings->forAddress($this->owner());
        if ($request->isMethod('POST')) {
            $this->checkToken($request);
            $p = $request->getPayload();
            $settings->displayName = trim($p->getString('display_name'));
            $settings->signature = rtrim(str_replace("\r\n", "\n", $p->getString('signature')));
            $settings->signatureOnReplies = $p->getBoolean('signature_on_replies');
            $settings->defaultReply = $p->getString('default_reply');
            $settings->undoSendSeconds = Input::int($p, 'undo_send_seconds');
            $settings->language = $p->getString('language', $settings->language);

            return $this->saveSettings($settings, 'account', 'Account saved');
        }

        return $this->section('account', ['settings' => $settings, 'errors' => [], 'agent' => $this->agent->isConfigured()]);
    }

    // ---- Reading -------------------------------------------------------------------

    #[Route('/reading', name: 'app_settings_reading', methods: ['GET', 'POST'])]
    public function reading(Request $request): Response
    {
        $settings = $this->settings->forAddress($this->owner());
        if ($request->isMethod('POST')) {
            $this->checkToken($request);
            $p = $request->getPayload();
            $settings->showPreview = $p->getBoolean('show_preview');
            $settings->conversationView = $p->getBoolean('conversation_view');
            $settings->markAsRead = $p->getString('mark_as_read');
            $settings->alwaysShowImages = $p->getBoolean('always_show_images');
            if ($p->has('image_senders_shown')) {
                $settings->imageSenders = array_values(array_intersect($settings->imageSenders, array_map('strval', $p->all('image_senders'))));
            }
            $resync = false;
            if ($p->has('muted_shown')) {
                $kept = array_map('strval', $p->all('muted'));
                $muted = array_values(array_filter($settings->mutedThreads, static fn (array $t): bool => \in_array($t['id'], $kept, true)));
                if (\count($muted) !== \count($settings->mutedThreads)) {
                    $settings->mutedThreads = $muted;
                    $resync = true;
                }
            }
            $settings->confirmDelete = $p->getBoolean('confirm_delete');
            $settings->desktopNotifications = $p->getBoolean('desktop_notifications');
            $settings->notifyContactsOnly = $p->getBoolean('notify_contacts_only');
            $settings->keyboardShortcuts = $p->getBoolean('keyboard_shortcuts');

            $response = $this->saveSettings($settings, 'reading', 'Reading settings saved');
            if ($resync) {
                $this->agent->syncUserRules($this->owner());
            }

            return $response;
        }

        return $this->section('reading', ['settings' => $settings, 'errors' => []]);
    }

    // ---- Folders -------------------------------------------------------------------

    #[Route('/folders', name: 'app_settings_folders', methods: ['GET', 'POST'])]
    public function folders(Request $request): Response
    {
        if ($request->isMethod('POST')) {
            $this->checkToken($request);
            $p = $request->getPayload();
            try {
                match ($p->getString('do')) {
                    'create' => $this->writer->createFolder($p->getString('name'), $p->getString('parent') ?: null),
                    'rename' => $this->writer->renameFolder($p->getString('path'), $p->getString('name')),
                    'delete' => $this->writer->deleteFolder($p->getString('path')),
                    default => throw new BadRequestHttpException('Unknown operation.'),
                };
                $this->addFlash('saved', match ($p->getString('do')) {
                    'create' => 'Folder created', 'rename' => 'Folder renamed', default => 'Folder deleted',
                });
            } catch (\InvalidArgumentException $e) {
                $this->addFlash('error', $e->getMessage());
            }

            return $this->redirect(LocalUrl::check($request->getPayload()->getString('back')) ?? $this->generateUrl('app_settings_folders'), Response::HTTP_SEE_OTHER);
        }

        return $this->section('folders', ['all_folders' => $this->reader->folders()]);
    }

    // ---- Labels ----------------------------------------------------------------------

    #[Route('/labels', name: 'app_settings_labels', methods: ['GET', 'POST'])]
    public function labels(Request $request): Response
    {
        $address = $this->owner();
        if ($request->isMethod('POST')) {
            $this->checkToken($request);
            $p = $request->getPayload();
            $do = $p->getString('do');
            if ('delete' === $do) {
                $label = $this->ownLabel(Input::int($p, 'id'));
                $this->writer->forgetKeyword($label->keyword);
                $this->labels->remove($label);
                $this->addFlash('done', 'Label deleted');
            } else {
                $label = 'update' === $do ? $this->ownLabel(Input::int($p, 'id')) : new Label($address);
                $label->name = trim($p->getString('name'));
                $label->hue = Input::int($p, 'hue');
                $errors = $this->validator->validate($label);
                $same = $this->labels->findByName($address, $label->name);
                if (\count($errors) > 0) {
                    $this->addFlash('error', (string) $errors->get(0)->getMessage());
                } elseif (null !== $same && $same->id !== $label->id) {
                    $this->addFlash('error', 'A label with this name already exists.');
                } else {
                    $label->position = $label->position ?: \count($this->labels->forOwner($address)) + 1;
                    $this->labels->save($label);
                    $this->addFlash('saved', 'update' === $do ? 'Label saved' : 'Label created');
                }
            }

            return $this->redirect(LocalUrl::check($request->getPayload()->getString('back')) ?? $this->generateUrl('app_settings_labels'), Response::HTTP_SEE_OTHER);
        }

        return $this->section('labels', ['labels' => $this->labels->forOwner($address)]);
    }

    // ---- Blocked senders -------------------------------------------------------------

    #[Route('/blocked', name: 'app_settings_blocked', methods: ['GET', 'POST'])]
    public function blocked(Request $request): Response
    {
        $address = $this->owner();
        if ($request->isMethod('POST')) {
            $this->checkToken($request);
            $p = $request->getPayload();
            if ('delete' === $p->getString('do')) {
                $entry = $this->blocked->find(Input::int($p, 'id'));
                if (null === $entry || $entry->owner !== mb_strtolower($address)) {
                    throw new NotFoundHttpException();
                }
                $this->blocked->remove($entry);
                $this->agent->syncUserRules($address);
                $this->addFlash('done', t('{address} unblocked', ['address' => $entry->pattern]));
            } else {
                $entry = new BlockedSender($address, $address);
                $entry->setPattern($p->getString('pattern'));
                $entry->action = $p->getString('action', 'junk');
                $errors = $this->validator->validate($entry);
                if ('reject' === $entry->action) {
                    $this->addFlash('error', 'Only administrators can reject senders for everyone.');
                } elseif (\count($errors) > 0) {
                    $this->addFlash('error', (string) $errors->get(0)->getMessage());
                } elseif (null !== $this->blocked->findOneBy(['owner' => $entry->owner, 'pattern' => $entry->pattern])) {
                    $this->addFlash('error', 'This sender is already blocked.');
                } elseif ($entry->matches($address)) {
                    $this->addFlash('error', 'You cannot block yourself.');
                } else {
                    $this->blocked->save($entry);
                    $this->agent->syncUserRules($address);
                    $this->addFlash('saved', t('{address} blocked', ['address' => $entry->pattern]));
                }
            }

            return $this->redirect(LocalUrl::check($request->getPayload()->getString('back')) ?? $this->generateUrl('app_settings_blocked'), Response::HTTP_SEE_OTHER);
        }

        return $this->section('blocked', [
            'entries' => $this->blocked->forOwner($address),
            'prefill' => $request->query->getString('pattern'),
            'agent' => $this->agent->isConfigured(),
        ]);
    }

    // ---- Filters ---------------------------------------------------------------------

    #[Route('/filters', name: 'app_settings_filters', methods: ['GET'])]
    public function filters(): Response
    {
        return $this->section('filters', ['filters' => $this->filters->forOwner($this->owner()), 'agent' => $this->agent->isConfigured()]);
    }

    /** For those who know Sieve: the script the server runs, to read or take elsewhere. */
    #[Route('/filters/sieve', name: 'app_settings_filters_sieve', methods: ['GET'])]
    public function sieveScript(): Response
    {
        return new Response($this->agent->script($this->owner()), 200, [
            'Content-Type' => 'text/plain; charset=utf-8',
            'Content-Disposition' => 'attachment; filename="mailbox.sieve"',
            'X-Content-Type-Options' => 'nosniff',
            'Cache-Control' => 'private, no-store',
        ]);
    }

    #[Route('/filters/new', name: 'app_settings_filters_new', methods: ['GET'])]
    #[Route('/filters/{id}', name: 'app_settings_filters_edit', requirements: ['id' => '\d+'], methods: ['GET'])]
    public function filter(Request $request, ?int $id = null): Response
    {
        $filter = null === $id ? new MailFilter($this->owner()) : $this->ownFilter($id);
        if (null === $id) {
            $from = $request->query->getString('from');
            $filter->name = '' === $from ? '' : 'From '.$from;
            $filter->conditions = [['field' => 'from', 'operator' => 'contains', 'value' => $from]];
            $filter->actions = [['type' => 'move', 'value' => '']];
        }

        return $this->filterForm($filter, []);
    }

    #[Route('/filters/save', name: 'app_settings_filters_save', methods: ['POST'])]
    public function saveFilter(Request $request, FilterRunner $runner): Response
    {
        $this->checkToken($request);
        $p = $request->getPayload();
        $address = $this->owner();
        $filter = Input::int($p, 'id') > 0 ? $this->ownFilter(Input::int($p, 'id')) : new MailFilter($address);
        $filter->name = trim($p->getString('name'));
        $filter->enabled = $p->getBoolean('enabled');
        $filter->matchAll = 'all' === $p->getString('match');
        $filter->stop = $p->getBoolean('stop');
        $filter->conditions = self::rows($p->all('condition'), ['field', 'operator', 'value'], static fn (array $r): bool => isset(MailFilter::FIELDS[$r['field']], MailFilter::OPERATORS[$r['operator']]) && '' !== trim($r['value']));
        $filter->actions = self::rows($p->all('action'), ['type', 'value'], static fn (array $r): bool => isset(MailFilter::ACTIONS[$r['type']]));

        $errors = [];
        foreach ($this->validator->validate($filter) as $violation) {
            $errors[$violation->getPropertyPath()] = (string) $violation->getMessage();
        }
        foreach ($filter->actions as $action) {
            if ('forward' === $action['type'] && false === filter_var($action['value'], \FILTER_VALIDATE_EMAIL)) {
                $errors['actions'] = 'Forwarding needs a valid address.';
            }
            if ('move' === $action['type'] && null === $this->reader->folder($action['value'])) {
                $errors['actions'] = 'Choose the folder to move to.';
            }
        }
        if (null === $filter->id && \count($this->filters->forOwner($address)) >= $this->plans->filters($this->accountAddress())) {
            $errors['name'] = 'Your plan has no room for another filter.';
        }
        if ([] !== $errors) {
            return $this->filterForm($filter, $errors, Response::HTTP_UNPROCESSABLE_ENTITY);
        }
        $filter->position = $filter->position ?: \count($this->filters->forOwner($address)) + 1;
        $this->filters->save($filter);
        $this->agent->syncUserRules($address);
        $this->addFlash('saved', 'Filter saved');
        if ($p->getBoolean('run_now')) {
            $this->runNow($runner, $filter);
        }

        return $this->redirectToRoute('app_settings_filters', status: Response::HTTP_SEE_OTHER);
    }

    #[Route('/filters/{id}/{do}', name: 'app_settings_filters_do', requirements: ['id' => '\d+', 'do' => 'delete|toggle|up|down|run'], methods: ['POST'])]
    public function filterAction(int $id, string $do, Request $request, FilterRunner $runner): RedirectResponse
    {
        $this->checkToken($request);
        $address = $this->owner();
        $filter = $this->ownFilter($id);
        if ('run' === $do) {
            $this->runNow($runner, $filter);

            return $this->redirectToRoute('app_settings_filters', status: Response::HTTP_SEE_OTHER);
        }
        if ('delete' === $do) {
            $this->filters->remove($filter);
            $this->addFlash('done', 'Filter deleted');
        } elseif ('toggle' === $do) {
            $filter->enabled = !$filter->enabled;
            $this->filters->save($filter);
        } else {
            // Swap with the neighbour, then renumber.
            $all = $this->filters->forOwner($address);
            $index = array_search($filter, $all, true);
            $other = $index + ('up' === $do ? -1 : 1);
            if (isset($all[$other])) {
                [$all[$index], $all[$other]] = [$all[$other], $all[$index]];
            }
            foreach ($all as $position => $item) {
                $item->position = $position + 1;
                $this->filters->save($item);
            }
        }
        $this->agent->syncUserRules($address);

        return $this->redirectToRoute('app_settings_filters', status: Response::HTTP_SEE_OTHER);
    }

    /** The filter on the messages already in Inbox. */
    private function runNow(FilterRunner $runner, MailFilter $filter): void
    {
        try {
            $n = $runner->run($filter);
            $this->addFlash('done', t('{n, plural, =0 {No message in Inbox matches this filter.} one {The filter sorted # message of Inbox.} other {The filter sorted # messages of Inbox.}}', ['n' => $n]));
        } catch (\InvalidArgumentException $e) {
            $this->addFlash('error', $e->getMessage());
        }
    }

    // ---- Vacation ------------------------------------------------------------------

    #[Route('/vacation', name: 'app_settings_vacation', methods: ['GET', 'POST'])]
    public function vacation(Request $request): Response
    {
        $settings = $this->settings->forAddress($this->owner());
        if ($request->isMethod('POST')) {
            $this->checkToken($request);
            $p = $request->getPayload();
            $settings->vacationEnabled = $p->getBoolean('enabled');
            $settings->vacationSubject = trim($p->getString('subject'));
            $settings->vacationBody = trim(str_replace("\r\n", "\n", $p->getString('body')));
            $settings->vacationStart = self::day($p->getString('start'));
            $settings->vacationEnd = self::day($p->getString('end'));
            $settings->vacationContactsOnly = $p->getBoolean('contacts_only');
            if ($settings->vacationEnabled && '' === $settings->vacationBody) {
                $this->addFlash('error', 'Write the message your correspondents will receive.');

                return $this->section('vacation', ['settings' => $settings, 'agent' => $this->agent->isConfigured()], Response::HTTP_UNPROCESSABLE_ENTITY);
            }
            $response = $this->saveSettings($settings, 'vacation', $settings->vacationEnabled ? 'Automatic reply turned on' : 'Automatic reply saved');
            $this->agent->syncUserRules($this->owner());

            return $response;
        }

        return $this->section('vacation', ['settings' => $settings, 'agent' => $this->agent->isConfigured()]);
    }

    // ---- Helpers ---------------------------------------------------------------------

    /**
     * @param array<string, mixed> $context
     */
    private function section(string $section, array $context = [], int $status = 200): Response
    {
        return $this->render('settings/'.$section.'.html.twig', $context + [
            'section' => $section,
            'folders' => $this->reader->folders(),
            'current' => null,
            'view' => 'settings',
        ], new Response(status: $status));
    }

    private function saveSettings(UserSettings $settings, string $section, string $done): Response
    {
        $errors = [];
        foreach ($this->validator->validate($settings) as $violation) {
            $errors[$violation->getPropertyPath()] = (string) $violation->getMessage();
        }
        if ([] !== $errors) {
            return $this->section($section, ['settings' => $settings, 'errors' => $errors, 'agent' => $this->agent->isConfigured()], Response::HTTP_UNPROCESSABLE_ENTITY);
        }
        $settings->touch();
        $this->settings->save($settings);
        $this->addFlash('saved', $done);

        return $this->redirectToRoute('app_settings_'.$section, status: Response::HTTP_SEE_OTHER);
    }

    /**
     * @param array<string, string> $errors
     */
    private function filterForm(MailFilter $filter, array $errors, int $status = 200): Response
    {
        return $this->section('filter', [
            'filter' => $filter,
            'errors' => $errors,
            'fields' => MailFilter::FIELDS,
            'operators' => MailFilter::OPERATORS,
            'actions' => MailFilter::ACTIONS,
            'labels' => $this->labels->forOwner($this->owner()),
        ], $status);
    }

    /**
     * Repeated form rows: condition[0][field], condition[0][value]….
     *
     * @template K of string
     *
     * @param array<mixed>                     $submitted
     * @param list<K>                          $keys
     * @param callable(array<K, string>): bool $keep
     *
     * @return list<array<K, string>>
     */
    private static function rows(array $submitted, array $keys, callable $keep): array
    {
        $rows = [];
        foreach ($submitted as $row) {
            if (!\is_array($row)) {
                continue;
            }
            $clean = [];
            foreach ($keys as $key) {
                $clean[$key] = mb_substr(trim((string) ($row[$key] ?? '')), 0, 200);
            }
            if ($keep($clean)) {
                $rows[] = $clean;
            }
        }

        return \array_slice($rows, 0, 20);
    }

    private static function day(string $value): ?\DateTimeImmutable
    {
        $day = \DateTimeImmutable::createFromFormat('!Y-m-d', $value);

        return false === $day ? null : $day;
    }

    private function ownTheme(int $id): CustomTheme
    {
        $theme = $this->customThemes->find($id);
        if (null === $theme || $theme->getOwner() !== mb_strtolower($this->owner())) {
            throw new NotFoundHttpException();
        }

        return $theme;
    }

    private function ownLabel(int $id): Label
    {
        $label = $this->labels->find($id);
        if (null === $label || $label->owner !== mb_strtolower($this->owner())) {
            throw new NotFoundHttpException();
        }

        return $label;
    }

    private function accountAddress(): string
    {
        $user = $this->getUser();
        \assert($user instanceof MailUser);

        return $user->getAddress();
    }

    private function ownFilter(int $id): MailFilter
    {
        $filter = $this->filters->find($id);
        if (null === $filter || $filter->owner !== mb_strtolower($this->owner())) {
            throw new NotFoundHttpException();
        }

        return $filter;
    }

    private function checkToken(Request $request): void
    {
        if (!$this->isCsrfTokenValid('settings', $request->getPayload()->getString('_token'))) {
            throw new BadRequestHttpException('Invalid CSRF token.');
        }
    }

    /** Owner of what is shown: the account, or the space being used. */
    private function owner(): string
    {
        $user = $this->getUser();
        \assert($user instanceof MailUser);

        return $user->dataKey();
    }
}
