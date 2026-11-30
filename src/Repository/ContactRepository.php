<?php

declare(strict_types=1);

namespace App\Repository;

use App\Entity\Contact;
use App\Mail\Address;
use Doctrine\Bundle\DoctrineBundle\Repository\ServiceEntityRepository;
use Doctrine\Persistence\ManagerRegistry;

/**
 * @extends ServiceEntityRepository<Contact>
 */
class ContactRepository extends ServiceEntityRepository
{
    public function __construct(ManagerRegistry $registry)
    {
        parent::__construct($registry, Contact::class);
    }

    public function save(Contact $entity): void
    {
        $this->getEntityManager()->persist($entity);
        $this->getEntityManager()->flush();
    }

    /**
     * @param list<Contact> $contacts
     */
    public function saveAll(array $contacts): void
    {
        foreach ($contacts as $contact) {
            $this->getEntityManager()->persist($contact);
        }
        $this->getEntityManager()->flush();
    }

    public function remove(Contact $entity): void
    {
        $this->getEntityManager()->remove($entity);
        $this->getEntityManager()->flush();
    }

    /**
     * @return list<Contact>
     */
    public function forOwner(string $owner, string $search = ''): array
    {
        $qb = $this->createQueryBuilder('c')
            ->where('c.owner = :owner')->setParameter('owner', mb_strtolower($owner))
            ->orderBy('c.favorite', 'DESC')->addOrderBy('c.name', 'ASC')->addOrderBy('c.address', 'ASC');
        if ('' !== trim($search)) {
            $qb->andWhere('LOWER(c.name) LIKE :q OR c.address LIKE :q OR LOWER(c.organization) LIKE :q')
                ->setParameter('q', '%'.addcslashes(mb_strtolower(trim($search)), '%_').'%');
        }

        return $qb->getQuery()->getResult();
    }

    /**
     * Address suggestions while typing: most contacted first.
     *
     * @return list<Contact>
     */
    public function suggest(string $owner, string $prefix, int $limit = 8): array
    {
        $prefix = addcslashes(mb_strtolower(trim($prefix)), '%_');
        if ('' === $prefix) {
            return [];
        }

        return $this->createQueryBuilder('c')
            ->where('c.owner = :owner')->setParameter('owner', mb_strtolower($owner))
            ->andWhere('c.address LIKE :start OR LOWER(c.name) LIKE :start OR LOWER(c.name) LIKE :word')
            ->setParameter('start', $prefix.'%')->setParameter('word', '% '.$prefix.'%')
            ->orderBy('c.favorite', 'DESC')->addOrderBy('c.timesContacted', 'DESC')
            ->setMaxResults($limit)
            ->getQuery()->getResult();
    }

    /**
     * Records that the user wrote to these addresses (creating contacts).
     *
     * @param list<Address> $addresses
     */
    public function remember(string $owner, array $addresses): void
    {
        $now = new \DateTimeImmutable();
        foreach ($addresses as $address) {
            $email = mb_strtolower($address->address);
            if ($email === mb_strtolower($owner)) {
                continue;
            }
            $contact = $this->findOneBy(['owner' => mb_strtolower($owner), 'address' => $email]) ?? new Contact($owner, $email, $address->name);
            if ('' === $contact->name && '' !== $address->name) {
                $contact->name = $address->name;
            }
            ++$contact->timesContacted;
            $contact->lastContacted = $now;
            $this->getEntityManager()->persist($contact);
        }
        $this->getEntityManager()->flush();
    }
}
