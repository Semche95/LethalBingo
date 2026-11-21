<?php

declare(strict_types=1);

namespace App\Tests\Service;

use App\Entity\Team;
use App\Service\RolledBackEntities;
use App\Tests\Controller\ControllerTestCase;

class RolledBackEntitiesTest extends ControllerTestCase
{
    public function testAnExistingEntityIsNotRolledBack(): void
    {
        $team = $this->createTeam();

        self::assertFalse($this->service(true)->isRolledBack(Team::class, $team->getId()));
    }

    public function testAnIdFoundNowhereIsRolledBackInDemoMode(): void
    {
        self::assertTrue($this->service(true)->isRolledBack(Team::class, 2_000_000_000));
    }

    public function testNothingIsRolledBackOutsideDemoMode(): void
    {
        self::assertFalse($this->service(false)->isRolledBack(Team::class, 2_000_000_000));
    }

    private function service(bool $demoMode): RolledBackEntities
    {
        return new RolledBackEntities($this->em, $demoMode);
    }
}
