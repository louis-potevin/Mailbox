<?php

declare(strict_types=1);

namespace App\Controller;

use App\Api\OpenApi;
use App\Api\PublicUrl;
use App\Documentation\Documentation;
use App\Repository\InstanceSettingsRepository;
use App\Server\MailServerAgent;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\DependencyInjection\Attribute\Autowire;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\RedirectResponse;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\HttpKernel\Exception\NotFoundHttpException;
use Symfony\Component\Routing\Attribute\Route;

/**
 * Pages for visitors, search engines and programs: home, documentation, and
 * the files they look for.
 */
final class PublicController extends AbstractController
{
    public function __construct(
        private readonly InstanceSettingsRepository $instance,
        private readonly Documentation $documentation,
        private readonly PublicUrl $url,
        #[Autowire(param: 'mailbox.domain')] private readonly string $domain,
        #[Autowire(param: 'mailbox.hostname')] private readonly string $hostname,
    ) {
    }

    #[Route('/', name: 'app_root', methods: ['GET'])]
    #[Route('/{_locale}', name: 'app_home', requirements: ['_locale' => 'en|fr'], methods: ['GET'])]
    public function home(MailServerAgent $agent): Response
    {
        $settings = $this->instance->current();
        if (!$settings->homePage) {
            return $this->redirectToRoute($this->isGranted('ROLE_USER') ? 'app_mailbox' : 'app_login');
        }

        return $this->render('public/home.html.twig', ['domain' => $this->domain, 'agent' => $agent->isConfigured(), 'settings' => $settings, 'mcp' => $this->url->mcp(), 'api' => $this->url->api()]);
    }

    #[Route('/docs/{page}', name: 'app_docs', requirements: ['page' => '[a-z]+'], defaults: ['page' => 'start'], methods: ['GET'])]
    #[Route('/{_locale}/docs/{page}', name: 'app_docs_locale', requirements: ['_locale' => 'en|fr', 'page' => '[a-z]+'], defaults: ['page' => 'start'], methods: ['GET'])]
    public function docs(string $page, Request $request): Response
    {
        $content = $this->documentation->page($request->getLocale(), $page) ?? throw new NotFoundHttpException();

        return $this->render('public/docs.html.twig', ['page' => $page, 'content' => $content, 'menu' => $this->documentation->menu($request->getLocale()), 'groups' => 'reference' === $page ? OpenApi::groups() : [], 'api' => $this->url->api()]);
    }

    /** Addresses given by the API in its errors. */
    #[Route('/docs/api/errors', name: 'app_docs_errors', methods: ['GET'])]
    public function errors(): RedirectResponse
    {
        return $this->redirectToRoute('app_docs', ['page' => 'errors'], Response::HTTP_MOVED_PERMANENTLY);
    }

    #[Route('/api/openapi.json', name: 'app_openapi', methods: ['GET'])]
    public function openApi(OpenApi $api): JsonResponse
    {
        $response = new JsonResponse($api->document($this->instance->current()->name));
        $response->setEncodingOptions(\JSON_UNESCAPED_SLASHES | \JSON_UNESCAPED_UNICODE | \JSON_PRETTY_PRINT);

        return $response->setPublic()->setMaxAge(3600);
    }

    // ---- For search engines

    #[Route('/robots.txt', name: 'app_robots', methods: ['GET'])]
    public function robots(): Response
    {
        $text = $this->instance->current()->indexable
            ? "User-agent: *\nAllow: /$\nAllow: /en$\nAllow: /fr$\nAllow: /docs\nAllow: /en/docs\nAllow: /fr/docs\nAllow: /assets/\nAllow: /theme.css\nAllow: /register$\nDisallow: /\n\nSitemap: ".$this->url->base()."/sitemap.xml\n"
            : "User-agent: *\nDisallow: /\n";

        return self::text($text);
    }

    #[Route('/sitemap.xml', name: 'app_sitemap', methods: ['GET'])]
    public function sitemap(): Response
    {
        if (!$this->instance->current()->indexable) {
            throw new NotFoundHttpException();
        }
        $pages = $this->instance->current()->homePage ? [''] : [];
        foreach ($this->documentation->pages() as $page) {
            $pages[] = '/docs'.('start' === $page ? '' : '/'.$page);
        }
        $response = $this->render('public/sitemap.xml.twig', ['base' => $this->url->base(), 'pages' => $pages]);
        $response->headers->set('Content-Type', 'application/xml');

        return $response;
    }

    /** What AI assistants look for: the documentation, in text. */
    #[Route('/llms.txt', name: 'app_llms', methods: ['GET'])]
    public function llms(): Response
    {
        $name = $this->instance->current()->name;
        $text = "# {$name}\n\n> Mail service with a webmail, a REST API and an MCP server.\n\n- API: {$this->url->api()} (OpenAPI: {$this->url->base()}/api/openapi.json)\n- MCP: {$this->url->mcp()}\n\n## Documentation\n\n";
        foreach ($this->documentation->pages() as $page) {
            $content = $this->documentation->page('en', $page);
            $text .= null === $content ? '' : "- [{$content->title}]({$this->url->base()}/en/docs/{$page}): {$content->description}\n";
        }

        return self::text($text);
    }

    // ---- For browsers and programs

    #[Route('/.well-known/change-password', name: 'app_change_password', methods: ['GET'])]
    public function changePassword(): RedirectResponse
    {
        return $this->redirectToRoute('app_settings_security');
    }

    #[Route('/.well-known/security.txt', name: 'app_security_txt', methods: ['GET'])]
    public function security(): Response
    {
        $contact = $this->instance->current()->supportAddress ?: throw new NotFoundHttpException();

        return self::text("Contact: mailto:{$contact}\nExpires: ".new \DateTimeImmutable('+6 months')->format('Y-m-d\T00:00:00\Z')."\nPreferred-Languages: en, fr\nCanonical: {$this->url->base()}/.well-known/security.txt\n");
    }

    /** Settings that Thunderbird and others look for. */
    #[Route('/.well-known/autoconfig/mail/config-v1.1.xml', name: 'app_autoconfig_well_known', methods: ['GET'])]
    #[Route('/mail/config-v1.1.xml', name: 'app_autoconfig', methods: ['GET'])]
    public function autoconfig(): Response
    {
        $response = $this->render('public/autoconfig.xml.twig', ['domain' => $this->domain, 'host' => $this->hostname, 'name' => $this->instance->current()->name]);
        $response->headers->set('Content-Type', 'application/xml');

        return $response;
    }

    private static function text(string $text): Response
    {
        return new Response($text, 200, ['Content-Type' => 'text/plain; charset=utf-8', 'Cache-Control' => 'public, max-age=3600']);
    }
}
