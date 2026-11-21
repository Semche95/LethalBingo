<?php

declare(strict_types=1);

namespace App\Tests\Service;

use App\Service\CurrentRefereeGroup;
use App\Tests\Controller\ControllerTestCase;
use Symfony\Component\Security\Core\Authentication\Token\UsernamePasswordToken;

class CurrentRefereeGroupTest extends ControllerTestCase
{
    private CurrentRefereeGroup $currentGroup;

    protected function setUp(): void
    {
        parent::setUp();
        $this->currentGroup = self::getContainer()->get(CurrentRefereeGroup::class);
    }

    public function testARefereeWorksInItsOwnGroup(): void
    {
        $group = $this->createGroup();
        $this->signIn($this->createUser(['ROLE_REFEREE'], $group));

        self::assertSame($group, $this->currentGroup->get());
        self::assertFalse($this->currentGroup->isAdmin());
    }

    public function testAnAdministratorHasNoGroup(): void
    {
        $this->signIn($this->createUser(['ROLE_ADMIN']));

        self::assertNull($this->currentGroup->get());
        self::assertTrue($this->currentGroup->isAdmin());
    }

    public function testTheActionOfARefereeStaysInItsGroupWhateverIsAsked(): void
    {
        $own = $this->createGroup();
        $other = $this->createGroup();
        $this->signIn($this->createUser(['ROLE_REFEREE'], $own));

        self::assertSame($own, $this->currentGroup->forAction($other->getId()));
        self::assertSame($own, $this->currentGroup->forAction(0));
    }

    public function testTheActionOfAnAdministratorTargetsTheGroupAskedFor(): void
    {
        $group = $this->createGroup();
        $this->signIn($this->createUser(['ROLE_ADMIN']));

        self::assertSame($group, $this->currentGroup->forAction($group->getId()));
        self::assertNull($this->currentGroup->forAction(0));
        self::assertNull($this->currentGroup->forAction(999999999));
    }

    private function signIn(object $user): void
    {
        self::getContainer()->get('security.token_storage')->setToken(new UsernamePasswordToken($user, 'main', $user->getRoles()));
    }
}
