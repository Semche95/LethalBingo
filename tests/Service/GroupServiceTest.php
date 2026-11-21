<?php

declare(strict_types=1);

namespace App\Tests\Service;

use App\Entity\ComputedMeasure;
use App\Entity\RefereeGroup;
use App\Entity\Rule;
use App\Service\GroupService;
use App\Tests\Controller\ControllerTestCase;
use DomainException;
use InvalidArgumentException;

class GroupServiceTest extends ControllerTestCase
{
    private GroupService $service;

    protected function setUp(): void
    {
        parent::setUp();
        $this->service = self::getContainer()->get(GroupService::class);
    }

    public function testCreatesAGroupWithAFullSetOfComputedRules(): void
    {
        $group = $this->service->create('  Brand new group ');

        self::assertSame('Brand new group', $group->getName());
        $rules = $this->em->getRepository(Rule::class)->findBy(['refereeGroup' => $group]);
        self::assertEqualsCanonicalizing(
            ComputedMeasure::cases(),
            array_map(static fn (Rule $rule): ?ComputedMeasure => $rule->getComputedMeasure(), $rules),
        );
        self::assertSame([0], array_values(array_unique(array_map(static fn (Rule $rule): int => $rule->getCoefficient(), $rules))));
    }

    public function testRefusesABlankName(): void
    {
        $this->expectException(InvalidArgumentException::class);

        $this->service->create('   ');
    }

    public function testRefusesANameAlreadyUsed(): void
    {
        $group = $this->createGroup();

        $this->expectException(InvalidArgumentException::class);

        $this->service->create($group->getName());
    }

    public function testRenamesAGroup(): void
    {
        $group = $this->createGroup();

        $this->service->rename($group, 'Renamed group');

        self::assertSame('Renamed group', $this->reload(RefereeGroup::class, $group->getId())->getName());
    }

    public function testRenamingToAnInvalidNameKeepsTheName(): void
    {
        $group = $this->createGroup();
        $name = $group->getName();

        try {
            $this->service->rename($group, '');
            self::fail('A blank name must be rejected.');
        } catch (InvalidArgumentException) {
        }

        self::assertSame($name, $group->getName());
    }

    public function testDeletesAnEmptyGroup(): void
    {
        $group = $this->service->create('Empty group ' . bin2hex(random_bytes(4)));
        $id = $group->getId();

        $this->service->delete($group);

        self::assertNull($this->reload(RefereeGroup::class, $id));
        self::assertSame([], $this->em->getRepository(Rule::class)->findBy(['refereeGroup' => $id]));
    }

    public function testRefusesToDeleteAGroupWithAFreeRule(): void
    {
        $group = $this->service->create('Ruled group ' . bin2hex(random_bytes(4)));
        $this->createFreeRule(group: $group);

        $this->expectException(DomainException::class);

        $this->service->delete($group);
    }

    public function testRefusesToDeleteAGroupWithContent(): void
    {
        $team = $this->createTeam();

        try {
            $this->service->delete($team->getRefereeGroup());
            self::fail('A group with a team must not be deleted.');
        } catch (DomainException) {
        }

        self::assertNotNull($this->reload(RefereeGroup::class, $team->getRefereeGroup()->getId()));
    }
}
