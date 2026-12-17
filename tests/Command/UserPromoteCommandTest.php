<?php

declare(strict_types=1);

namespace App\Tests\Command;

use App\Entity\User;
use App\Factory\UserFactory;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\Console\Application;
use Symfony\Bundle\FrameworkBundle\Test\KernelTestCase;
use Symfony\Component\Console\Command\Command;
use Symfony\Component\Console\Tester\CommandTester;
use Zenstruck\Foundry\Test\Factories;
use Zenstruck\Foundry\Test\ResetDatabase;

final class UserPromoteCommandTest extends KernelTestCase
{
    use Factories;
    use ResetDatabase;

    private const string EMAIL = 'jane@example.com';

    private CommandTester $tester;

    protected function setUp(): void
    {
        $this->tester = new CommandTester((new Application(self::bootKernel()))->find('app:user:promote'));
    }

    public function testUserIsPromotedToAdmin(): void
    {
        UserFactory::createOne(['email' => self::EMAIL]);

        $this->tester->execute(['email' => self::EMAIL]);

        $this->tester->assertCommandIsSuccessful();
        self::assertStringContainsString('is now an administrator', $this->tester->getDisplay());
        self::assertSame(['ROLE_ADMIN', 'ROLE_USER'], $this->reloadUser()->getRoles());
    }

    public function testEmailIsMatchedIgnoringCaseAndSurroundingSpaces(): void
    {
        UserFactory::createOne(['email' => self::EMAIL]);

        $this->tester->execute(['email' => ' Jane@Example.COM ']);

        $this->tester->assertCommandIsSuccessful();
        self::assertContains('ROLE_ADMIN', $this->reloadUser()->getRoles());
    }

    public function testUnknownEmailFailsWithoutPromotingAnyone(): void
    {
        UserFactory::createOne(['email' => self::EMAIL]);

        $this->tester->execute(['email' => 'unknown@example.com']);

        self::assertSame(Command::FAILURE, $this->tester->getStatusCode());
        self::assertStringContainsString('No user found', $this->tester->getDisplay());
        self::assertNotContains('ROLE_ADMIN', $this->reloadUser()->getRoles());
    }

    public function testPromotingAnAdminAgainChangesNothing(): void
    {
        UserFactory::new()->admin()->create(['email' => self::EMAIL]);

        $this->tester->execute(['email' => self::EMAIL]);

        $this->tester->assertCommandIsSuccessful();
        self::assertStringContainsString('already an administrator', $this->tester->getDisplay());
        self::assertSame(['ROLE_ADMIN', 'ROLE_USER'], $this->reloadUser()->getRoles());
    }

    public function testEmailArgumentIsRequired(): void
    {
        $this->expectExceptionMessage('Not enough arguments (missing: "email")');

        $this->tester->execute([]);
    }

    private function reloadUser(): User
    {
        $entityManager = self::getContainer()->get(EntityManagerInterface::class);
        $entityManager->clear();

        $user = $entityManager->getRepository(User::class)->findOneBy(['email' => self::EMAIL]);
        self::assertNotNull($user);

        return $user;
    }
}
