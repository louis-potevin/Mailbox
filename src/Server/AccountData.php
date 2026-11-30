<?php

declare(strict_types=1);

namespace App\Server;

use App\Entity\AccountDeletion;
use App\Entity\ApiToken;
use App\Entity\AppPassword;
use App\Entity\BlockedSender;
use App\Entity\Contact;
use App\Entity\CustomTheme;
use App\Entity\Label;
use App\Entity\MailFilter;
use App\Entity\TwoFactor;
use App\Entity\UserSettings;
use App\Entity\WebSession;
use Doctrine\ORM\EntityManagerInterface;

/**
 * What the application keeps about an account, besides its mail.
 */
final readonly class AccountData
{
    public function __construct(private EntityManagerInterface $em)
    {
    }

    /** Ends every API token and connected application. */
    public function revokeTokens(string $address): void
    {
        $this->em->createQueryBuilder()->delete(ApiToken::class, 'e')->where('e.owner = :owner')->setParameter('owner', mb_strtolower($address))->getQuery()->execute();
    }

    /**
     * Forgets an account: someone given the same address later must not find
     * the settings, contacts or rules of the previous owner.
     */
    public function erase(string $address): void
    {
        $address = mb_strtolower($address);
        $this->em->wrapInTransaction(function () use ($address): void {
            foreach ([Contact::class, Label::class, MailFilter::class, BlockedSender::class, CustomTheme::class, TwoFactor::class, AppPassword::class, WebSession::class, AccountDeletion::class, ApiToken::class] as $entity) {
                $this->em->createQueryBuilder()->delete($entity, 'e')->where('e.owner = :owner')->setParameter('owner', $address)->getQuery()->execute();
            }
            $this->em->createQueryBuilder()->delete(UserSettings::class, 'e')->where('e.address = :owner')->setParameter('owner', $address)->getQuery()->execute();
        });
    }
}
