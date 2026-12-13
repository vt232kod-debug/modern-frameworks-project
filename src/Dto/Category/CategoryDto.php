<?php

namespace App\Dto\Category;

use Symfony\Component\Validator\Constraints as Assert;

/**
 * Used for POST (groups Default + create) and PATCH (group Default only),
 * so on PATCH every field is optional but still validated when present.
 */
final class CategoryDto
{
    public function __construct(
        #[Assert\NotBlank(groups: ['create'])]
        #[Assert\Length(min: 2, max: 100)]
        public readonly ?string $name = null,

        #[Assert\Length(max: 1000)]
        public readonly ?string $description = null,
    ) {
    }
}
