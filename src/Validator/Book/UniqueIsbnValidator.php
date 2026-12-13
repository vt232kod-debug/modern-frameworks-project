<?php

namespace App\Validator\Book;

use App\Entity\Book\Book;
use App\Repository\Book\BookRepository;
use Symfony\Component\Validator\Constraint;
use Symfony\Component\Validator\ConstraintValidator;
use Symfony\Component\Validator\Exception\UnexpectedTypeException;

class UniqueIsbnValidator extends ConstraintValidator
{
    public function __construct(private readonly BookRepository $bookRepository)
    {
    }

    public function validate(mixed $value, Constraint $constraint): void
    {
        if (!$constraint instanceof UniqueIsbn) {
            throw new UnexpectedTypeException($constraint, UniqueIsbn::class);
        }

        if (null === $value || '' === $value) {
            return;
        }

        $existing = $this->bookRepository->findOneBy(['isbn' => $value]);
        if (null === $existing) {
            return;
        }

        // On update the book being validated is allowed to keep its own ISBN.
        $current = $this->context->getObject();
        if ($current instanceof Book && null !== $current->getId() && $existing->getId() === $current->getId()) {
            return;
        }

        $this->context->buildViolation($constraint->message)
            ->setParameter('{{ value }}', (string) $value)
            ->addViolation();
    }
}
