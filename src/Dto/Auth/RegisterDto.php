<?php

namespace App\Dto\Auth;

use Symfony\Component\Validator\Constraints as Assert;

final class RegisterDto
{
    public function __construct(
        #[Assert\NotBlank]
        #[Assert\Email]
        #[Assert\Length(max: 180)]
        public readonly ?string $email = null,

        #[Assert\NotBlank]
        #[Assert\Length(min: 8, max: 64, minMessage: 'Password must be at least {{ limit }} characters long.')]
        public readonly ?string $password = null,

        #[Assert\NotBlank]
        #[Assert\Length(min: 2, max: 100)]
        public readonly ?string $firstName = null,

        #[Assert\NotBlank]
        #[Assert\Length(min: 2, max: 100)]
        public readonly ?string $lastName = null,
    ) {
    }
}
