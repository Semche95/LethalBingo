<?php

declare(strict_types=1);

namespace App\DataFixtures;

use App\Entity\RefereeGroup;
use Doctrine\Bundle\FixturesBundle\Fixture;
use Doctrine\Persistence\ObjectManager;

/**
 * Two groups of referees, to see that each one only sees its own content.
 */
class RefereeGroupFixtures extends Fixture
{
    public const array NAMES = ['Compagnie Alpha', 'Compagnie Beta'];

    // Groups numbered from 0 in the order of NAMES.
    public static function reference(int $index): string
    {
        return 'referee_group_' . $index;
    }

    public function load(ObjectManager $manager): void
    {
        foreach (self::NAMES as $index => $name) {
            $group = new RefereeGroup()->setName($name);
            $manager->persist($group);
            $this->addReference(self::reference($index), $group);
        }

        $manager->flush();
    }
}
