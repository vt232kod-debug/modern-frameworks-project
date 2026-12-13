<?php

namespace App\Service\Loan;

use App\Dto\Common\PaginatedResult;
use App\Dto\Loan\LoanFilterDto;
use App\Entity\Book\Book;
use App\Entity\Loan\Loan;
use App\Entity\Loan\LoanStatus;
use App\Entity\User\User;
use App\Exception\BookNotAvailableException;
use App\Exception\DuplicateActiveLoanException;
use App\Exception\LoanAlreadyReturnedException;
use App\Exception\LoanLimitExceededException;
use App\Exception\ResourceNotFoundException;
use App\Repository\Loan\LoanRepository;
use Doctrine\DBAL\LockMode;
use Doctrine\ORM\EntityManagerInterface;

class LoanService
{
    public const MAX_OPEN_LOANS = 3;

    public function __construct(
        private readonly LoanRepository $loanRepository,
        private readonly EntityManagerInterface $entityManager,
    ) {
    }

    public function get(int $id): Loan
    {
        $this->refreshOverdueStatuses();

        return $this->loanRepository->find($id)
            ?? throw ResourceNotFoundException::forEntity('Loan', $id);
    }

    /**
     * @return PaginatedResult<Loan>
     */
    public function listForUser(User $user, LoanFilterDto $filter): PaginatedResult
    {
        $this->refreshOverdueStatuses();

        return $this->loanRepository->findByFilter($filter, $user);
    }

    /**
     * @return PaginatedResult<Loan>
     */
    public function listAll(LoanFilterDto $filter): PaginatedResult
    {
        $this->refreshOverdueStatuses();

        return $this->loanRepository->findByFilter($filter);
    }

    /**
     * Creates an active loan for 14 days and takes one copy of the book.
     */
    public function borrow(User $user, int $bookId): Loan
    {
        return $this->entityManager->wrapInTransaction(function () use ($user, $bookId): Loan {
            // Row lock: two parallel requests cannot take the last copy twice.
            $book = $this->entityManager->find(Book::class, $bookId, LockMode::PESSIMISTIC_WRITE)
                ?? throw ResourceNotFoundException::forEntity('Book', $bookId);

            if ($book->getAvailableCopies() <= 0) {
                throw new BookNotAvailableException();
            }
            if ($this->loanRepository->hasOpenLoan($user, $book)) {
                throw new DuplicateActiveLoanException();
            }
            if ($this->loanRepository->countOpenByUser($user) >= self::MAX_OPEN_LOANS) {
                throw new LoanLimitExceededException(sprintf('You cannot have more than %d active loans.', self::MAX_OPEN_LOANS));
            }

            $loan = new Loan($user, $book);
            $book->decreaseAvailableCopies();

            $this->entityManager->persist($loan);
            // Loan and Book are saved by a single flush.
            $this->entityManager->flush();

            return $loan;
        });
    }

    /**
     * Ownership is checked by the controller before calling this method.
     */
    public function returnLoan(Loan $loan): Loan
    {
        if ($loan->isReturned()) {
            throw new LoanAlreadyReturnedException();
        }

        $loan->setStatus(LoanStatus::Returned)
            ->setReturnedAt(new \DateTimeImmutable());
        $loan->getBook()->increaseAvailableCopies();

        // Loan and Book are saved by a single flush.
        $this->entityManager->flush();

        return $loan;
    }

    /**
     * Called on every read, so the "overdue" status and the status filter are always up to date.
     */
    private function refreshOverdueStatuses(): void
    {
        $this->loanRepository->markOverdue(new \DateTimeImmutable());
    }
}
