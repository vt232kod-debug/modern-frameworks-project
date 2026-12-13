<?php

namespace App\Service\Author;

use App\Dto\Author\AuthorDto;
use App\Entity\Author\Author;
use App\Exception\ResourceInUseException;
use App\Exception\ResourceNotFoundException;
use App\Repository\Author\AuthorRepository;
use App\Repository\Book\BookRepository;
use Doctrine\ORM\EntityManagerInterface;

class AuthorService
{
    public function __construct(
        private readonly AuthorRepository $authorRepository,
        private readonly BookRepository $bookRepository,
        private readonly EntityManagerInterface $entityManager,
    ) {
    }

    /**
     * @return list<Author>
     */
    public function list(): array
    {
        return $this->authorRepository->findBy([], ['lastName' => 'ASC', 'firstName' => 'ASC']);
    }

    public function get(int $id): Author
    {
        return $this->authorRepository->find($id)
            ?? throw ResourceNotFoundException::forEntity('Author', $id);
    }

    public function create(AuthorDto $dto): Author
    {
        $author = new Author();
        $this->apply($author, $dto);

        $this->entityManager->persist($author);
        $this->entityManager->flush();

        return $author;
    }

    public function update(int $id, AuthorDto $dto): Author
    {
        $author = $this->get($id);
        $this->apply($author, $dto);
        $this->entityManager->flush();

        return $author;
    }

    public function delete(int $id): void
    {
        $author = $this->get($id);

        if ($this->bookRepository->count(['author' => $author]) > 0) {
            throw new ResourceInUseException('Author has books and cannot be deleted.');
        }

        $this->entityManager->remove($author);
        $this->entityManager->flush();
    }

    private function apply(Author $author, AuthorDto $dto): void
    {
        if (null !== $dto->firstName) {
            $author->setFirstName($dto->firstName);
        }
        if (null !== $dto->lastName) {
            $author->setLastName($dto->lastName);
        }
        if (null !== $dto->birthYear) {
            $author->setBirthYear($dto->birthYear);
        }
        if (null !== $dto->country) {
            $author->setCountry($dto->country);
        }
    }
}
