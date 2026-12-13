<?php

namespace App\Service\Book;

use App\Dto\Book\BookDto;
use App\Dto\Book\BookFilterDto;
use App\Dto\Common\PaginatedResult;
use App\Entity\Author\Author;
use App\Entity\Book\Book;
use App\Entity\Category\Category;
use App\Exception\ResourceInUseException;
use App\Exception\ResourceNotFoundException;
use App\Exception\ValidationException;
use App\Repository\Author\AuthorRepository;
use App\Repository\Book\BookRepository;
use App\Repository\Category\CategoryRepository;
use App\Repository\Loan\LoanRepository;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Component\Validator\ConstraintViolation;
use Symfony\Component\Validator\ConstraintViolationList;
use Symfony\Component\Validator\Validator\ValidatorInterface;

class BookService
{
    public function __construct(
        private readonly BookRepository $bookRepository,
        private readonly CategoryRepository $categoryRepository,
        private readonly AuthorRepository $authorRepository,
        private readonly LoanRepository $loanRepository,
        private readonly EntityManagerInterface $entityManager,
        private readonly ValidatorInterface $validator,
    ) {
    }

    /**
     * @return PaginatedResult<Book>
     */
    public function list(BookFilterDto $filter): PaginatedResult
    {
        return $this->bookRepository->findByFilter($filter);
    }

    public function get(int $id): Book
    {
        return $this->bookRepository->find($id)
            ?? throw ResourceNotFoundException::forEntity('Book', $id);
    }

    public function create(BookDto $dto): Book
    {
        $book = new Book();
        $book->setTotalCopies((int) $dto->totalCopies);
        // By default every copy of a new book is available.
        $book->setAvailableCopies($dto->availableCopies ?? (int) $dto->totalCopies);
        $this->save($book, $this->apply($book, $dto));

        return $book;
    }

    public function update(int $id, BookDto $dto): Book
    {
        $book = $this->get($id);

        if (null !== $dto->totalCopies) {
            // Copies that are on loan stay on loan, so shift availableCopies by the same delta.
            $delta = $dto->totalCopies - $book->getTotalCopies();
            $book->setTotalCopies($dto->totalCopies);
            if (null === $dto->availableCopies) {
                $book->setAvailableCopies($book->getAvailableCopies() + $delta);
            }
        }
        if (null !== $dto->availableCopies) {
            $book->setAvailableCopies($dto->availableCopies);
        }

        $this->save($book, $this->apply($book, $dto));

        return $book;
    }

    public function delete(int $id): void
    {
        $book = $this->get($id);

        if ($this->loanRepository->count(['book' => $book]) > 0) {
            throw new ResourceInUseException('Book has loans and cannot be deleted.');
        }

        $this->entityManager->remove($book);
        $this->entityManager->flush();
    }

    /**
     * Copies DTO values onto the entity and returns violations for unknown category or author ids.
     */
    private function apply(Book $book, BookDto $dto): ConstraintViolationList
    {
        $violations = new ConstraintViolationList();

        if (null !== $dto->title) {
            $book->setTitle($dto->title);
        }
        if (null !== $dto->isbn) {
            $book->setIsbn($dto->isbn);
        }
        if (null !== $dto->publishedYear) {
            $book->setPublishedYear($dto->publishedYear);
        }
        if (null !== $dto->pages) {
            $book->setPages($dto->pages);
        }
        if (null !== $dto->categoryId) {
            $category = $this->categoryRepository->find($dto->categoryId);
            $category instanceof Category
                ? $book->setCategory($category)
                : $violations->add($this->notFoundViolation('categoryId', 'Category', $dto->categoryId));
        }
        if (null !== $dto->authorId) {
            $author = $this->authorRepository->find($dto->authorId);
            $author instanceof Author
                ? $book->setAuthor($author)
                : $violations->add($this->notFoundViolation('authorId', 'Author', $dto->authorId));
        }

        return $violations;
    }

    private function save(Book $book, ConstraintViolationList $violations): void
    {
        // Entity-level rules: #[UniqueIsbn] and availableCopies <= totalCopies.
        $violations->addAll($this->validator->validate($book));
        if (\count($violations) > 0) {
            throw new ValidationException($violations);
        }

        $this->entityManager->persist($book);
        $this->entityManager->flush();
    }

    private function notFoundViolation(string $field, string $entityName, int $id): ConstraintViolation
    {
        $message = sprintf('%s with id %d not found.', $entityName, $id);

        return new ConstraintViolation($message, $message, [], null, $field, $id);
    }
}
