<?php

declare(strict_types=1);

namespace App\Server;

use App\Entity\AccountDeletion;
use App\Entity\AccountKey;
use App\Entity\Alias;
use App\Entity\ApiToken;
use App\Entity\AppPassword;
use App\Entity\BlockedSender;
use App\Entity\ConnectedAccount;
use App\Entity\Contact;
use App\Entity\CustomTheme;
use App\Entity\FollowUp;
use App\Entity\Label;
use App\Entity\MailFilter;
use App\Entity\Passkey;
use App\Entity\ReplyTemplate;
use App\Entity\ScheduledMessage;
use App\Entity\Snooze;
use App\Entity\Subscription;
use App\Entity\TransferJob;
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

    /** Forgets what is kept for one space. */
    public function eraseSpace(ConnectedAccount $account): void
    {
        $this->em->wrapInTransaction(function () use ($account): void {
            foreach ([Contact::class, Label::class, MailFilter::class, BlockedSender::class, CustomTheme::class, Snooze::class, ReplyTemplate::class, FollowUp::class] as $entity) {
                $this->em->createQueryBuilder()->delete($entity, 'e')->where('e.owner = :owner')->setParameter('owner', $account->dataKey())->getQuery()->execute();
            }
            $this->em->createQueryBuilder()->delete(UserSettings::class, 'e')->where('e.address = :owner')->setParameter('owner', $account->dataKey())->getQuery()->execute();
            $this->em->createQueryBuilder()->delete(TransferJob::class, 'e')->where('e.sourceId = :id')->setParameter('id', $account->id)->getQuery()->execute();
            $this->em->remove($account);
        });
    }

    /**
     * @return list<string> identifiers of the account's API tokens
     */
    public function tokens(string $address): array
    {
        return array_map(static fn (ApiToken $t): string => $t->id, $this->em->getRepository(ApiToken::class)->findBy(['owner' => mb_strtolower($address)]));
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
            foreach ([Contact::class, Label::class, MailFilter::class, BlockedSender::class, CustomTheme::class, TwoFactor::class, AppPassword::class, WebSession::class, AccountDeletion::class, ApiToken::class, ConnectedAccount::class, AccountKey::class, TransferJob::class, Subscription::class, ScheduledMessage::class, Snooze::class, Passkey::class, Alias::class, ReplyTemplate::class, FollowUp::class] as $entity) {
                $this->em->createQueryBuilder()->delete($entity, 'e')->where('e.owner = :owner OR SUBSTRING(e.owner, 1, :length) = :spaces')->setParameter('owner', $address)->setParameter('spaces', $address.'#')->setParameter('length', mb_strlen($address) + 1)->getQuery()->execute();
            }
            $this->em->createQueryBuilder()->delete(\App\Entity\Notification::class, 'e')->where('e.recipient = :owner')->setParameter('owner', $address)->getQuery()->execute();
            $this->em->createQueryBuilder()->delete(UserSettings::class, 'e')->where('e.address = :owner OR SUBSTRING(e.address, 1, :length) = :spaces')->setParameter('owner', $address)->setParameter('spaces', $address.'#')->setParameter('length', mb_strlen($address) + 1)->getQuery()->execute();
        });
    }
}
