<?php

namespace App\Entity\Book;

use App\Entity\Author\Author;
use App\Entity\Category\Category;
use App\Repository\Book\BookRepository;
use App\Validator\Book\UniqueIsbn;
use Doctrine\ORM\Mapping as ORM;
use Symfony\Component\Serializer\Attribute\Groups;
use Symfony\Component\Validator\Constraints as Assert;
use Symfony\Component\Validator\Context\ExecutionContextInterface;

#[ORM\Entity(repositoryClass: BookRepository::class)]
#[ORM\Index(name: 'idx_book_title', columns: ['title'])]
class Book
{
    #[ORM\Id]
    #[ORM\GeneratedValue]
    #[ORM\Column]
    #[Groups(['book:read', 'loan:read'])]
    private ?int $id = null;

    #[ORM\Column(length: 255)]
    #[Groups(['book:read', 'loan:read'])]
    private string $title = '';

    #[ORM\Column(length: 13, unique: true)]
    #[UniqueIsbn]
    #[Groups(['book:read', 'loan:read'])]
    private string $isbn = '';

    #[ORM\Column]
    #[Groups(['book:read'])]
    private int $publishedYear = 0;

    #[ORM\Column]
    #[Groups(['book:read'])]
    private int $pages = 0;

    #[ORM\Column]
    #[Groups(['book:read'])]
    private int $totalCopies = 0;

    #[ORM\Column]
    #[Groups(['book:read'])]
    #[Assert\PositiveOrZero]
    private int $availableCopies = 0;

    #[ORM\Column]
    #[Groups(['book:read'])]
    private \DateTimeImmutable $createdAt;

    #[ORM\ManyToOne(inversedBy: 'books')]
    #[ORM\JoinColumn(nullable: false)]
    #[Groups(['book:read'])]
    private ?Category $category = null;

    #[ORM\ManyToOne(inversedBy: 'books')]
    #[ORM\JoinColumn(nullable: false)]
    #[Groups(['book:read'])]
    private ?Author $author = null;

    public function __construct()
    {
        $this->createdAt = new \DateTimeImmutable();
    }

    /**
     * Cross-field rule: available copies can never exceed the total.
     * Checked on the entity, so a PATCH that changes only one field is covered too.
     */
    #[Assert\Callback]
    public function validateCopies(ExecutionContextInterface $context): void
    {
        if ($this->availableCopies > $this->totalCopies) {
            $context->buildViolation('Available copies ({{ available }}) cannot be greater than total copies ({{ total }}).')
                ->setParameter('{{ available }}', (string) $this->availableCopies)
                ->setParameter('{{ total }}', (string) $this->totalCopies)
                ->atPath('availableCopies')
                ->addViolation();
        }
    }

    public function getId(): ?int
    {
        return $this->id;
    }

    public function getTitle(): string
    {
        return $this->title;
    }

    public function setTitle(string $title): static
    {
        $this->title = trim($title);

        return $this;
    }

    public function getIsbn(): string
    {
        return $this->isbn;
    }

    public function setIsbn(string $isbn): static
    {
        $this->isbn = $isbn;

        return $this;
    }

    public function getPublishedYear(): int
    {
        return $this->publishedYear;
    }

    public function setPublishedYear(int $publishedYear): static
    {
        $this->publishedYear = $publishedYear;

        return $this;
    }

    public function getPages(): int
    {
        return $this->pages;
    }

    public function setPages(int $pages): static
    {
        $this->pages = $pages;

        return $this;
    }

    public function getTotalCopies(): int
    {
        return $this->totalCopies;
    }

    public function setTotalCopies(int $totalCopies): static
    {
        $this->totalCopies = $totalCopies;

        return $this;
    }

    public function getAvailableCopies(): int
    {
        return $this->availableCopies;
    }

    public function setAvailableCopies(int $availableCopies): static
    {
        $this->availableCopies = $availableCopies;

        return $this;
    }

    public function decreaseAvailableCopies(): static
    {
        --$this->availableCopies;

        return $this;
    }

    public function increaseAvailableCopies(): static
    {
        ++$this->availableCopies;

        return $this;
    }

    public function getCreatedAt(): \DateTimeImmutable
    {
        return $this->createdAt;
    }

    public function getCategory(): ?Category
    {
        return $this->category;
    }

    public function setCategory(Category $category): static
    {
        $this->category = $category;

        return $this;
    }

    public function getAuthor(): ?Author
    {
        return $this->author;
    }

    public function setAuthor(Author $author): static
    {
        $this->author = $author;

        return $this;
    }
}
