<?php

namespace App\Entity\Loan;

use App\Entity\Book\Book;
use App\Entity\User\User;
use App\Repository\Loan\LoanRepository;
use Doctrine\ORM\Mapping as ORM;
use Symfony\Component\Serializer\Attribute\Groups;

#[ORM\Entity(repositoryClass: LoanRepository::class)]
#[ORM\Index(name: 'idx_loan_status', columns: ['status'])]
class Loan
{
    public const LOAN_PERIOD_DAYS = 14;

    #[ORM\Id]
    #[ORM\GeneratedValue]
    #[ORM\Column]
    #[Groups(['loan:read'])]
    private ?int $id = null;

    #[ORM\Column(length: 20, enumType: LoanStatus::class)]
    #[Groups(['loan:read'])]
    private LoanStatus $status = LoanStatus::Active;

    #[ORM\Column]
    #[Groups(['loan:read'])]
    private \DateTimeImmutable $borrowedAt;

    #[ORM\Column]
    #[Groups(['loan:read'])]
    private \DateTimeImmutable $dueAt;

    #[ORM\Column(nullable: true)]
    #[Groups(['loan:read'])]
    private ?\DateTimeImmutable $returnedAt = null;

    #[ORM\ManyToOne]
    #[ORM\JoinColumn(nullable: false)]
    #[Groups(['loan:admin'])]
    private User $user;

    #[ORM\ManyToOne]
    #[ORM\JoinColumn(nullable: false)]
    #[Groups(['loan:read'])]
    private Book $book;

    public function __construct(User $user, Book $book, ?\DateTimeImmutable $borrowedAt = null)
    {
        $this->user = $user;
        $this->book = $book;
        $this->borrowedAt = $borrowedAt ?? new \DateTimeImmutable();
        $this->dueAt = $this->borrowedAt->modify(sprintf('+%d days', self::LOAN_PERIOD_DAYS));
    }

    public function getId(): ?int
    {
        return $this->id;
    }

    public function getStatus(): LoanStatus
    {
        return $this->status;
    }

    public function setStatus(LoanStatus $status): static
    {
        $this->status = $status;

        return $this;
    }

    public function getBorrowedAt(): \DateTimeImmutable
    {
        return $this->borrowedAt;
    }

    public function getDueAt(): \DateTimeImmutable
    {
        return $this->dueAt;
    }

    public function getReturnedAt(): ?\DateTimeImmutable
    {
        return $this->returnedAt;
    }

    public function setReturnedAt(?\DateTimeImmutable $returnedAt): static
    {
        $this->returnedAt = $returnedAt;

        return $this;
    }

    public function getUser(): User
    {
        return $this->user;
    }

    public function getBook(): Book
    {
        return $this->book;
    }

    public function isReturned(): bool
    {
        return null !== $this->returnedAt;
    }
}
