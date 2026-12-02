<?php

declare(strict_types=1);

namespace App\Twig;

use App\Entity\ReplyTemplate;
use App\Repository\ReplyTemplateRepository;
use App\Security\MailUser;
use Symfony\Bundle\SecurityBundle\Security;
use Twig\Attribute\AsTwigFunction;

/** The signed-in person's templates, for the compose window. */
final readonly class TemplateExtension
{
    public function __construct(
        private ReplyTemplateRepository $templates,
        private Security $security,
    ) {
    }

    /**
     * @return list<ReplyTemplate>
     */
    #[AsTwigFunction('reply_templates')]
    public function replyTemplates(): array
    {
        $user = $this->security->getUser();

        return $user instanceof MailUser ? $this->templates->forOwner($user->getAddress()) : [];
    }
}
