<?php

declare(strict_types=1);

namespace App\Service;

use App\Entity\ComputedMeasure;
use App\Entity\RefereeGroup;
use App\Entity\Rule;
use App\Repository\RefereeGroupRepository;
use Doctrine\ORM\EntityManagerInterface;
use DomainException;
use InvalidArgumentException;
use Symfony\Component\Validator\Validator\ValidatorInterface;

/**
 * Administration of the groups of referees: creation, renaming and deletion.
 */
final readonly class GroupService
{
    public function __construct(
        private EntityManagerInterface $em,
        private RefereeGroupRepository $groups,
        private ValidatorInterface $validator,
    ) {
    }

    /**
     * Creates the group with a full set of computed rules (coefficient 0), as
     * every group has its own rules.
     *
     * @throws InvalidArgumentException when the name is blank, too long or already used
     */
    public function create(string $name): RefereeGroup
    {
        $group = new RefereeGroup()->setName($name);
        $this->assertValid($group);

        $this->em->persist($group);
        foreach (ComputedMeasure::cases() as $measure) {
            $this->em->persist(new Rule()
                ->setRefereeGroup($group)
                ->setComputedMeasure($measure)
                ->setCoefficient(0));
        }
        $this->em->flush();

        return $group;
    }

    /**
     * @throws InvalidArgumentException when the name is blank, too long or already used
     */
    public function rename(RefereeGroup $group, string $name): void
    {
        $oldName = $group->getName();
        $group->setName($name);

        try {
            $this->assertValid($group);
        } catch (InvalidArgumentException $e) {
            $group->setName($oldName);

            throw $e;
        }

        $this->em->flush();
    }

    /**
     * @throws DomainException when the group still holds a referee, a team, a bingo, a game or a free rule
     */
    public function delete(RefereeGroup $group): void
    {
        if (!$this->groups->isEmpty($group)) {
            throw new DomainException('A group can only be deleted when it is empty');
        }

        // An empty group only holds its computed rules, which go with it.
        foreach ($this->em->getRepository(Rule::class)->findBy(['refereeGroup' => $group]) as $rule) {
            $this->em->remove($rule);
        }
        $this->em->remove($group);
        $this->em->flush();
    }

    private function assertValid(RefereeGroup $group): void
    {
        $violations = $this->validator->validate($group);
        if (\count($violations) > 0) {
            throw new InvalidArgumentException((string) $violations->get(0)->getMessage());
        }
    }
}
