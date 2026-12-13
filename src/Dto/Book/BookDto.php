<?php

namespace App\Dto\Book;

use App\Validator\Book\ValidIsbn;
use Symfony\Component\Validator\Constraints as Assert;

/**
 * Used for POST (groups Default + create) and PATCH (group Default only).
 * The availableCopies <= totalCopies rule is checked on the Book entity,
 * because on PATCH only one of the two values may be sent.
 */
final class BookDto
{
    public function __construct(
        #[Assert\NotBlank(groups: ['create'])]
        #[Assert\Length(min: 1, max: 255)]
        public readonly ?string $title = null,

        #[Assert\NotBlank(groups: ['create'])]
        #[Assert\Regex(pattern: '/^\d{13}$/', message: 'ISBN must contain exactly 13 digits.')]
        #[ValidIsbn]
        public readonly ?string $isbn = null,

        #[Assert\NotNull(groups: ['create'])]
        #[Assert\Range(min: 1450, maxPropertyPath: 'currentYear')]
        public readonly ?int $publishedYear = null,

        #[Assert\NotNull(groups: ['create'])]
        #[Assert\Positive]
        public readonly ?int $pages = null,

        #[Assert\NotNull(groups: ['create'])]
        #[Assert\Positive]
        public readonly ?int $totalCopies = null,

        #[Assert\PositiveOrZero]
        public readonly ?int $availableCopies = null,

        #[Assert\NotNull(groups: ['create'])]
        #[Assert\Positive]
        public readonly ?int $categoryId = null,

        #[Assert\NotNull(groups: ['create'])]
        #[Assert\Positive]
        public readonly ?int $authorId = null,
    ) {
    }

    /**
     * Upper bound for the published year range (property path "currentYear").
     */
    public function getCurrentYear(): int
    {
        return (int) date('Y');
    }
}
