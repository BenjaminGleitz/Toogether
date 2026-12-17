<?php

declare(strict_types=1);

namespace App\Command;

use App\Repository\UserRepository;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Component\Console\Attribute\Argument;
use Symfony\Component\Console\Attribute\AsCommand;
use Symfony\Component\Console\Command\Command;
use Symfony\Component\Console\Style\SymfonyStyle;

#[AsCommand(
    name: 'app:user:promote',
    description: 'Grant ROLE_ADMIN to an existing user',
)]
final readonly class UserPromoteCommand
{
    private const string ADMIN_ROLE = 'ROLE_ADMIN';

    public function __construct(
        private UserRepository $userRepository,
        private EntityManagerInterface $entityManager,
    ) {
    }

    public function __invoke(
        SymfonyStyle $io,
        #[Argument('Email address of the user to promote')] string $email,
    ): int {
        // Same lookup as the login form: the email is trimmed and lowercased
        $user = $this->userRepository->loadUserByIdentifier($email);

        if (null === $user) {
            $io->error(\sprintf('No user found with email "%s".', $email));

            return Command::FAILURE;
        }

        if (\in_array(self::ADMIN_ROLE, $user->getRoles(), true)) {
            $io->note(\sprintf('"%s" is already an administrator.', $user->getUserIdentifier()));

            return Command::SUCCESS;
        }

        $user->addRole(self::ADMIN_ROLE);
        $this->entityManager->flush();

        $io->success(\sprintf('"%s" is now an administrator. They must log in again to get the new role.', $user->getUserIdentifier()));

        return Command::SUCCESS;
    }
}
