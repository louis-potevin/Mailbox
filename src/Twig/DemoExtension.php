<?php

declare(strict_types=1);

namespace App\Twig;

use App\Demo\DemoMailbox;
use Symfony\Component\HttpFoundation\RequestStack;
use Twig\Attribute\AsTwigFunction;

/**
 * Exposes the demonstration mailbox to the home page, in the reader's language,
 * so the product reproductions are live markup rather than screenshots.
 */
final readonly class DemoExtension
{
    public function __construct(private RequestStack $requests)
    {
    }

    private function locale(): string
    {
        return $this->requests->getCurrentRequest()?->getLocale() ?? 'en';
    }

    /** @return list<array<string, mixed>> */
    #[AsTwigFunction('demo_inbox')]
    public function inbox(): array
    {
        return DemoMailbox::inbox($this->locale());
    }

    /** @return array<string, mixed> */
    #[AsTwigFunction('demo_thread')]
    public function thread(): array
    {
        return DemoMailbox::thread($this->locale());
    }

    /** @return list<string> */
    #[AsTwigFunction('demo_folders')]
    public function folders(): array
    {
        return DemoMailbox::folders($this->locale());
    }

    /** @return array<string, int> */
    #[AsTwigFunction('demo_labels')]
    public function labels(): array
    {
        return DemoMailbox::labels($this->locale());
    }

    /** @return array{subject: string, text: string} */
    #[AsTwigFunction('demo_compose')]
    public function compose(): array
    {
        return DemoMailbox::compose($this->locale());
    }

    /** @return array<string, mixed> */
    #[AsTwigFunction('demo_cleanup')]
    public function cleanup(): array
    {
        return DemoMailbox::cleanup($this->locale());
    }
}
