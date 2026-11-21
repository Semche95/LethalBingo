<?php

declare(strict_types=1);

namespace App\DataFixtures;

use App\Entity\RefereeGroup;
use App\Entity\Team;
use App\Entity\TeamMember;
use Doctrine\Common\DataFixtures\DependentFixtureInterface;
use Doctrine\Persistence\ObjectManager;

/**
 * Fixture for loading teams data.
 */
class TeamFixtures extends DefaultFixture implements DependentFixtureInterface
{
    public function __construct(private readonly FixtureTexts $texts)
    {
    }

    /**
     * Load teams data.
     */
    public function load(ObjectManager $manager): void
    {
        // Members and group index of each team, in the order of FixtureTexts::teamNames().
        $teams = [
            [['VoidWalker', 'Kairo', 'Biscotte', 'Solstice'], 0],
            [['Tofu', 'BrokenCompass', 'Nox', 'Cactus'], 0],
            [['Torque', 'Moka', 'Warden', 'DeadPixel'], 0],
            [['Flint', 'Kuma', 'Echo', 'Pika'], 1],
            [['CopperHead', 'Zephyr', 'Arctis', 'Crow'], 1],
        ];
        foreach ($this->texts->teamNames() as $i => $name) {
            [$members, $groupIndex] = $teams[$i];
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
