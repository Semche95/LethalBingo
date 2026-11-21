<?php

declare(strict_types=1);

namespace App\DataFixtures;

use App\Entity\BingoSquareCategory;
use Doctrine\Persistence\ObjectManager;

/**
 * Fixture for loading bingo square categories data.
 */
class BingoSquareCategoryFixtures extends DefaultFixture
{
    public function __construct(private readonly FixtureTexts $texts)
    {
    }

    public static function reference(int $index): string
    {
        return 'category_' . $index;
    }

    /**
     * Load bingo square categories data.
     */
    public function load(ObjectManager $manager): void
    {
        // Position of the categories, in the order of their labels.
        $positions = [3, 5, 1, 4, 2];
        foreach ($this->texts->categoryLabels() as $i => $label) {
            $position = $positions[$i];
            $category = new BingoSquareCategory()
                ->setLabel($label)
                ->setPosition($position);
            $manager->persist($category);
            $this->addReference(self::reference($i), $category);
        }
        $manager->flush();
    }
}
