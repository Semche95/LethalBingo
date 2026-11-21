<?php

declare(strict_types=1);

namespace App\Tests\Service;

use App\Entity\RefereeGroup;
use App\Entity\User;
use App\Service\UserAccountService;
use Doctrine\ORM\EntityManagerInterface;
use InvalidArgumentException;
use PHPUnit\Framework\TestCase;
use Symfony\Component\PasswordHasher\Hasher\UserPasswordHasherInterface;

class UserAccountServiceTest extends TestCase
{
    public function testCreatesAnAccountWithTheRefereeRoleAndAGeneratedPassword(): void
    {
        $em = $this->createMock(EntityManagerInterface::class);
        $em->expects(self::once())->method('persist');
        $em->expects(self::once())->method('flush');
        $user = new User()->setUsername('newcomer')->setRefereeGroup(new RefereeGroup());

        $password = $this->service($em)->createReferee($user);

        self::assertSame(['ROLE_REFEREE', 'ROLE_USER'], $user->getRoles());
        self::assertSame('hashed:' . $password, $user->getPassword());
        self::assertGreaterThanOrEqual(16, strlen($password));
    }

    public function testGeneratesADifferentPasswordEachTime(): void
    {
        $service = $this->service($this->createStub(EntityManagerInterface::class));

        self::assertNotSame($service->createReferee(new User()->setRefereeGroup(new RefereeGroup())), $service->createReferee(new User()->setRefereeGroup(new RefereeGroup())));
    }

    public function testChangingTheRoleClosesTheOpenSessions(): void
    {
        $em = $this->createMock(EntityManagerInterface::class);
        $em->expects(self::once())->method('flush');
        $user = new User()->setRoles(['ROLE_REFEREE']);

        $this->service($em)->changeRole($user, 'ROLE_ADMIN');

        self::assertContains('ROLE_ADMIN', $user->getRoles());
        self::assertSame(1, $user->getSessionVersion());
    }

    public function testRefusesARoleThatCannotBeAssigned(): void
    {
        $user = new User()->setRoles(['ROLE_REFEREE']);

        $this->expectException(InvalidArgumentException::class);

        try {
            $this->service($this->createStub(EntityManagerInterface::class))->changeRole($user, 'ROLE_USER');
        } finally {
            self::assertSame(0, $user->getSessionVersion());
        }
    }

    public function testResettingThePasswordClosesTheOpenSessions(): void
    {
        $user = new User()->setPassword('old');

        $password = $this->service($this->createStub(EntityManagerInterface::class))->resetPassword($user);

        self::assertSame('hashed:' . $password, $user->getPassword());
        self::assertSame(1, $user->getSessionVersion());
    }

    public function testDeletesTheAccount(): void
    {
        $user = new User();
        $em = $this->createMock(EntityManagerInterface::class);
        $em->expects(self::once())->method('remove')->with($user);
        $em->expects(self::once())->method('flush');

        $this->service($em)->delete($user);
    }

    private function service(EntityManagerInterface $em): UserAccountService
    {
        $hasher = $this->createStub(UserPasswordHasherInterface::class);
        $hasher->method('hashPassword')->willReturnCallback(static fn (User $user, string $plain): string => 'hashed:' . $plain);

        return new UserAccountService($em, $hasher);
    }
}
