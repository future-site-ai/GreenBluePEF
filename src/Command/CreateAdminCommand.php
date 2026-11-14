<?php

declare(strict_types=1);

namespace App\Command;

use App\Entity\User;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Component\Console\Attribute\AsCommand;
use Symfony\Component\Console\Command\Command;
use Symfony\Component\Console\Input\InputArgument;
use Symfony\Component\Console\Input\InputInterface;
use Symfony\Component\Console\Output\OutputInterface;
use Symfony\Component\Console\Style\SymfonyStyle;
use Symfony\Component\PasswordHasher\Hasher\UserPasswordHasherInterface;

#[AsCommand(name: 'app:create-admin', description: 'Create an administrator (asks for the password)')]
final class CreateAdminCommand extends Command
{
    public function __construct(
        private readonly EntityManagerInterface $em,
        private readonly UserPasswordHasherInterface $hasher,
    ) {
        parent::__construct();
    }

    protected function configure(): void
    {
        $this->addArgument('email', InputArgument::REQUIRED, 'Email address used to log in');
    }

    protected function execute(InputInterface $input, OutputInterface $output): int
    {
        $io = new SymfonyStyle($input, $output);
        $email = strtolower(trim((string) $input->getArgument('email')));
        if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
            $io->error('Not a valid email address.');

            return Command::FAILURE;
        }
        if ($this->em->getRepository(User::class)->findOneBy(['email' => $email]) !== null) {
            $io->error('A user with this email already exists.');

            return Command::FAILURE;
        }

        $password = (string) $io->askHidden('Password (min. 12 characters)', static function (?string $value): string {
            if ($value === null || mb_strlen($value) < 12) {
                throw new \RuntimeException('Use at least 12 characters.');
            }

            return $value;
        });

        $user = (new User())
            ->setEmail($email)
            ->setFirstName('Admin')
            ->setLastName('')
            ->setRoles(['ROLE_ADMIN'])
            ->setIsVerified(true)
            ->setCreatedAt(new \DateTime());
        $user->setPassword($this->hasher->hashPassword($user, $password));
        $this->em->persist($user);
        $this->em->flush();

        $io->success(sprintf('Administrator %s created.', $email));

        return Command::SUCCESS;
    }
}
