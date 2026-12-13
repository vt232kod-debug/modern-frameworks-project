<?php

namespace App\Repository\Loan;

use App\Entity\Book\Book;
use App\Entity\Loan\Loan;
use App\Entity\User\User;
use Doctrine\Bundle\DoctrineBundle\Repository\ServiceEntityRepository;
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
}
