<?php

declare(strict_types=1);

namespace App\Tests\Repository;

use App\Entity\RefereeGroup;
use App\Repository\RefereeGroupRepository;
use App\Service\GroupService;
use App\Tests\Controller\ControllerTestCase;

class RefereeGroupRepositoryTest extends ControllerTestCase
{
    private RefereeGroupRepository $repository;

    protected function setUp(): void
    {
        parent::setUp();
        $this->repository = self::getContainer()->get(RefereeGroupRepository::class);
    }

    public function testCountsTheContentOfEachGroup(): void
    {
        $group = $this->createGroup();
        $this->createUser(['ROLE_REFEREE'], $group);
        $this->createGame($this->createRound(1, 1, group: $group));

        $rows = array_filter($this->repository->findAllWithCounts(), static fn (array $row): bool => $row['id'] === $group->getId());

        self::assertCount(1, $rows);
        $row = array_first($rows);
        self::assertSame($group->getName(), $row['name']);
        self::assertSame([1, 1, 1, 1], [(int) $row['referees'], (int) $row['teams'], (int) $row['bingos'], (int) $row['games']]);
        // Only free rules count: the computed rules go with the group.
        self::assertSame(0, (int) $row['rules']);
    }

    public function testAGroupIsEmptyOnlyWithoutAnyContent(): void
    {
        $empty = self::getContainer()->get(GroupService::class)->create('Empty group ' . bin2hex(random_bytes(4)));

        self::assertTrue($this->repository->isEmpty($empty));
        $this->createFreeRule(group: $empty);
        self::assertFalse($this->repository->isEmpty($empty));
        self::assertFalse($this->repository->isEmpty($this->createTeam()->getRefereeGroup()));
    }

    public function testAGroupWithOnlyARefereeIsNotEmpty(): void
    {
        $group = new RefereeGroup()->setName('Referee group ' . bin2hex(random_bytes(4)));
        $this->em->persist($group);
        $this->em->flush();
        $this->createUser(['ROLE_REFEREE'], $group);

        self::assertFalse($this->repository->isEmpty($group));
    }
}
