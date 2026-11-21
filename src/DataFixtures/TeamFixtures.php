<?php

declare(strict_types=1);

namespace App\DataFixtures;

use App\Entity\RefereeGroup;
use App\Entity\Team;
use App\Entity\TeamMember;
use Doctrine\Bundle\FixturesBundle\Fixture;
use Doctrine\Common\DataFixtures\DependentFixtureInterface;
use Doctrine\Persistence\ObjectManager;

/**
 * Fixture for loading teams data.
 */
class TeamFixtures extends Fixture implements DependentFixtureInterface
{
    /**
     * Load teams data.
     */
    public function load(ObjectManager $manager): void
    {
        $teams = [
            ['Ministère du quota', ['VoidWalker', 'Kairo', 'Biscotte', 'Solstice'], 0],
            ['Les bras cassés', ['Tofu', 'BrokenCompass', 'Nox', 'Cactus'], 0],
            ['Service des pertes acceptables', ['Torque', 'Moka', 'Warden', 'DeadPixel'], 0],
            ['Les chasseurs de bracken', ['Flint', 'Kuma', 'Echo', 'Pika'], 1],
            ['Les collectionneurs d\'apparatus', ['CopperHead', 'Zephyr', 'Arctis', 'Crow'], 1],
        ];
        foreach ($teams as [$name, $members, $groupIndex]) {
            $team = new Team()
                ->setName($name)
                ->setRefereeGroup($this->getReference(RefereeGroupFixtures::reference($groupIndex), RefereeGroup::class));
            foreach ($members as $i => $memberName) {
                $member = new TeamMember()
                    ->setCaptain($i === 0)
                    ->setName($memberName);
                $team->addMember($member);
            }
            $manager->persist($team);
        }
        $manager->flush();
    }

    public function getDependencies(): array
    {
        return [RefereeGroupFixtures::class];
    }
}
