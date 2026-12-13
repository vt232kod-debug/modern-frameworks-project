<?php

namespace App\Service\Auth;

use App\Dto\Auth\RegisterDto;
use App\Entity\User\User;
use App\Exception\ValidationException;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Component\PasswordHasher\Hasher\UserPasswordHasherInterface;
use Symfony\Component\Validator\Validator\ValidatorInterface;

class AuthService
{
    public function __construct(
        private readonly EntityManagerInterface $entityManager,
        private readonly UserPasswordHasherInterface $passwordHasher,
        private readonly ValidatorInterface $validator,
    ) {
    }

    /**
     * Registers a regular user. Any role sent in the request body is ignored.
     */
    public function register(RegisterDto $dto): User
    {
        return $this->createUser($dto->email, $dto->password, $dto->firstName, $dto->lastName, [User::ROLE_USER]);
    }

    /**
     * @param list<string> $roles
     */
    public function createUser(string $email, string $plainPassword, string $firstName, string $lastName, array $roles): User
    {
        $user = (new User())
            ->setEmail($email)
            ->setFirstName($firstName)
            ->setLastName($lastName)
            ->setRoles($roles);

        // Checks #[UniqueEntity] on the email before hashing the password.
        $violations = $this->validator->validate($user);
        if (\count($violations) > 0) {
            throw new ValidationException($violations);
        }

        $user->setPassword($this->passwordHasher->hashPassword($user, $plainPassword));

        $this->entityManager->persist($user);
        $this->entityManager->flush();

        return $user;
    }
}
