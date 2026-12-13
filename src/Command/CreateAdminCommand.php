<?php

namespace App\Command;

use App\Entity\User\User;
use App\Exception\ValidationException;
use App\Service\Auth\AuthService;
use Symfony\Component\Console\Attribute\AsCommand;
use Symfony\Component\Console\Command\Command;
use Symfony\Component\Console\Input\InputArgument;
use Symfony\Component\Console\Input\InputInterface;
use Symfony\Component\Console\Output\OutputInterface;
use Symfony\Component\Console\Style\SymfonyStyle;

#[AsCommand(name: 'app:create-admin', description: 'Creates a user with ROLE_ADMIN')]
class CreateAdminCommand extends Command
{
    private const MIN_PASSWORD_LENGTH = 8;

    public function __construct(private readonly AuthService $authService)
    {
        parent::__construct();
    }

    protected function configure(): void
    {
        $this
            ->addArgument('email', InputArgument::REQUIRED, 'Admin email')
            ->addArgument('password', InputArgument::REQUIRED, 'Admin password (min 8 characters)');
    }

    protected function execute(InputInterface $input, OutputInterface $output): int
    {
        $io = new SymfonyStyle($input, $output);
        $email = (string) $input->getArgument('email');
        $password = (string) $input->getArgument('password');

        if (mb_strlen($password) < self::MIN_PASSWORD_LENGTH) {
            $io->error(sprintf('Password must be at least %d characters long.', self::MIN_PASSWORD_LENGTH));

            return Command::FAILURE;
        }

        try {
            $this->authService->createUser($email, $password, 'Admin', 'Admin', [User::ROLE_ADMIN]);
        } catch (ValidationException $e) {
            foreach ($e->getViolations() as $violation) {
                $io->error(sprintf('%s: %s', $violation->getPropertyPath(), $violation->getMessage()));
            }

            return Command::FAILURE;
        }

        $io->success(sprintf('Admin "%s" created.', $email));

        return Command::SUCCESS;
    }
}
