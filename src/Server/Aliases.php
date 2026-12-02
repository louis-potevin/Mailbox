<?php

declare(strict_types=1);

namespace App\Server;

use App\Billing\Plans;
use App\Entity\Alias;
use App\Repository\AliasRepository;
use Symfony\Component\DependencyInjection\Attribute\Autowire;

/** The other addresses of an account. */
final readonly class Aliases
{
    public function __construct(
        private AliasRepository $aliases,
        private MailServerAgent $agent,
        private AccountCloser $closer,
        private Plans $plans,
        #[Autowire(param: 'mailbox.domain')] private string $domain,
    ) {
    }

    /** Those that a plan no longer covers still receive, but are not written from. */
    public function allowed(string $owner): int
    {
        return $this->plans->aliases($owner);
    }

    /**
     * @return list<string>
     */
    public function sendable(string $owner): array
    {
        return array_map(static fn (Alias $a): string => $a->address, \array_slice($this->aliases->forOwner($owner), 0, $this->allowed($owner)));
    }

    /**
     * Signatures of the addresses one writes from, when they have their own.
     *
     * @return array<string, string> address => signature
     */
    public function signatures(string $owner): array
    {
        $signatures = [];
        foreach (\array_slice($this->aliases->forOwner($owner), 0, $this->allowed($owner)) as $alias) {
            if ('' !== trim($alias->signature)) {
                $signatures[$alias->address] = $alias->signature;
            }
        }

        return $signatures;
    }

    public function sign(Alias $alias, string $signature): void
    {
        $alias->signature = mb_substr(trim(str_replace("\r\n", "\n", $signature)), 0, 2000);
        $this->aliases->save($alias);
    }

    public function create(string $owner, string $name, string $note): Alias
    {
        $name = mb_strtolower(trim($name));
        $address = $name.'@'.$this->domain;
        if (\count($this->aliases->forOwner($owner)) >= $this->allowed($owner)) {
            throw new \InvalidArgumentException('Your plan has no room for another address.');
        }
        if (null !== ($refused = AddressName::refusal($name))) {
            throw new \InvalidArgumentException($refused);
        }
        if ($this->closer->wasUsed($address) || null !== $this->aliases->findOneBy(['address' => $address])) {
            throw new \InvalidArgumentException('This address is not available.');
        }
        try {
            $this->agent->createAlias($owner, $address);
        } catch (AgentException $e) {
            throw new \InvalidArgumentException(str_contains($e->getMessage(), 'already exists') ? 'This address is not available.' : $e->getMessage(), 0, $e);
        }
        $alias = new Alias(mb_strtolower($owner), $address, mb_substr(trim($note), 0, 80));
        $this->aliases->save($alias);

        return $alias;
    }

    /** Nobody gets it after: mail for its owner would go to someone else. */
    public function remove(Alias $alias): void
    {
        $this->agent->deleteAlias($alias->owner, $alias->address);
        $this->closer->retire($alias->address);
        $this->aliases->remove($alias);
    }
}
