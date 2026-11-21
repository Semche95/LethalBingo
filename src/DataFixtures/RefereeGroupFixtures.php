<?php

declare(strict_types=1);

namespace App\DataFixtures;

use App\Entity\RefereeGroup;
use Doctrine\Persistence\ObjectManager;

/**
 * Two groups of referees, to see that each one only sees its own content.
 */
class RefereeGroupFixtures extends DefaultFixture
{
    public const int COUNT = 2;

    public function __construct(private readonly FixtureTexts $texts)
    {
    }

    // Groups numbered from 0 in the order of FixtureTexts::groupNames().
    public static function reference(int $index): string
    {
        return 'referee_group_' . $index;
    }

    public function load(ObjectManager $manager): void
    {
        foreach ($this->texts->groupNames() as $index => $name) {
            $group = new RefereeGroup()->setName($name);
            $manager->persist($group);
            $this->addReference(self::reference($index), $group);
        }

        $manager->flush();
    }
}
