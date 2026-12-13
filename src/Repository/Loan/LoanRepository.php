<?php

namespace App\Repository\Loan;

use App\Dto\Common\PaginatedResult;
use App\Dto\Loan\LoanFilterDto;
use App\Entity\Book\Book;
use App\Entity\Loan\Loan;
use App\Entity\Loan\LoanStatus;
use App\Entity\User\User;
use Doctrine\Bundle\DoctrineBundle\Repository\ServiceEntityRepository;
use Doctrine\ORM\Tools\Pagination\Paginator;
use Doctrine\Persistence\ManagerRegistry;

/**
 * @extends ServiceEntityRepository<Loan>
 */
class LoanRepository extends ServiceEntityRepository
{
    public function __construct(ManagerRegistry $registry)
    {
        parent::__construct($registry, Loan::class);
    }

    /**
     * Not returned loans (status active or overdue) of the user.
     */
    public function countOpenByUser(User $user): int
    {
        return (int) $this->createQueryBuilder('l')
            ->select('COUNT(l.id)')
            ->andWhere('l.user = :user')
            ->andWhere('l.returnedAt IS NULL')
            ->setParameter('user', $user)
            ->getQuery()
            ->getSingleScalarResult();
    }

    public function hasOpenLoan(User $user, Book $book): bool
    {
        $count = (int) $this->createQueryBuilder('l')
            ->select('COUNT(l.id)')
            ->andWhere('l.user = :user')
            ->andWhere('l.book = :book')
            ->andWhere('l.returnedAt IS NULL')
            ->setParameter('user', $user)
            ->setParameter('book', $book)
            ->getQuery()
            ->getSingleScalarResult();

        return $count > 0;
    }

    /**
     * Bulk update: active loans whose due date has passed become overdue.
     *
     * @return int number of updated loans
     */
    public function markOverdue(\DateTimeImmutable $now): int
    {
        return $this->createQueryBuilder('l')
            ->update()
            ->set('l.status', ':overdue')
            ->andWhere('l.status = :active')
            ->andWhere('l.returnedAt IS NULL')
            ->andWhere('l.dueAt < :now')
            ->setParameter('overdue', LoanStatus::Overdue)
            ->setParameter('active', LoanStatus::Active)
            ->setParameter('now', $now)
            ->getQuery()
            ->execute();
    }

    /**
     * @return PaginatedResult<Loan>
     */
    public function findByFilter(LoanFilterDto $filter, ?User $owner = null): PaginatedResult
    {
        $qb = $this->createQueryBuilder('l')
            ->addSelect('b', 'u')
            ->innerJoin('l.book', 'b')
            ->innerJoin('l.user', 'u')
            ->orderBy('l.borrowedAt', 'DESC')
            ->addOrderBy('l.id', 'DESC');

        if (null !== $owner) {
            $qb->andWhere('l.user = :owner')->setParameter('owner', $owner);
        } elseif (null !== $filter->userId) {
            $qb->andWhere('u.id = :userId')->setParameter('userId', $filter->userId);
        }
        if (null !== $filter->status) {
            $qb->andWhere('l.status = :status')->setParameter('status', LoanStatus::from($filter->status));
        }

        $qb->setFirstResult($filter->getOffset())
            ->setMaxResults($filter->itemsPerPage);

        $paginator = new Paginator($qb->getQuery(), fetchJoinCollection: false);

        return new PaginatedResult(
            iterator_to_array($paginator->getIterator(), false),
            \count($paginator),
            $filter->page,
            $filter->itemsPerPage,
        );
    }
}
