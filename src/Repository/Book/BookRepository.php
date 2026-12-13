<?php

namespace App\Repository\Book;

use App\Dto\Book\BookFilterDto;
use App\Dto\Common\PaginatedResult;
use App\Entity\Book\Book;
use Doctrine\Bundle\DoctrineBundle\Repository\ServiceEntityRepository;
use Doctrine\ORM\Tools\Pagination\Paginator;
use Doctrine\Persistence\ManagerRegistry;

/**
 * @extends ServiceEntityRepository<Book>
 */
class BookRepository extends ServiceEntityRepository
{
    /**
     * Whitelist: query values never go into the SQL directly.
     */
    private const SORT_COLUMNS = [
        'title' => 'b.title',
        'publishedYear' => 'b.publishedYear',
        'createdAt' => 'b.createdAt',
    ];

    public function __construct(ManagerRegistry $registry)
    {
        parent::__construct($registry, Book::class);
    }

    /**
     * @return PaginatedResult<Book>
     */
    public function findByFilter(BookFilterDto $filter): PaginatedResult
    {
        $qb = $this->createQueryBuilder('b')
            ->addSelect('c', 'a')
            ->innerJoin('b.category', 'c')
            ->innerJoin('b.author', 'a');

        if (null !== $filter->title && '' !== trim($filter->title)) {
            $qb->andWhere('LOWER(b.title) LIKE :title')
                ->setParameter('title', '%'.mb_strtolower(addcslashes(trim($filter->title), '%_')).'%');
        }
        if (null !== $filter->categoryId) {
            $qb->andWhere('c.id = :categoryId')->setParameter('categoryId', $filter->categoryId);
        }
        if (null !== $filter->authorId) {
            $qb->andWhere('a.id = :authorId')->setParameter('authorId', $filter->authorId);
        }
        if (null !== $filter->yearFrom) {
            $qb->andWhere('b.publishedYear >= :yearFrom')->setParameter('yearFrom', $filter->yearFrom);
        }
        if (null !== $filter->yearTo) {
            $qb->andWhere('b.publishedYear <= :yearTo')->setParameter('yearTo', $filter->yearTo);
        }
        if (true === $filter->available) {
            $qb->andWhere('b.availableCopies > 0');
        }

        $sortColumn = self::SORT_COLUMNS[$filter->sort] ?? self::SORT_COLUMNS['createdAt'];
        $direction = 'asc' === $filter->order ? 'ASC' : 'DESC';
        $qb->orderBy($sortColumn, $direction)
            // Secondary sort keeps pages stable when values are equal.
            ->addOrderBy('b.id', 'ASC')
            ->setFirstResult($filter->getOffset())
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
