<?php

namespace App\Dto\Author;

use Symfony\Component\Validator\Constraints as Assert;

/**
 * Used for POST (groups Default + create) and PATCH (group Default only).
 */
final class AuthorDto
{
    public function __construct(
        #[Assert\NotBlank(groups: ['create'])]
        #[Assert\Length(min: 1, max: 100)]
        public readonly ?string $firstName = null,

        #[Assert\NotBlank(groups: ['create'])]
        #[Assert\Length(min: 1, max: 100)]
        public readonly ?string $lastName = null,

        #[Assert\Range(min: 1000, maxPropertyPath: 'currentYear')]
        public readonly ?int $birthYear = null,

        #[Assert\NotBlank(groups: ['create'])]
        #[Assert\Length(min: 2, max: 100)]
        public readonly ?string $country = null,
    ) {
    }

    /**
     * Upper bound for the birth year range (property path "currentYear").
     */
    public function getCurrentYear(): int
    {
        return (int) date('Y');
    }
}
