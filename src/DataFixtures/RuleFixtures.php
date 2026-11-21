<?php

declare(strict_types=1);

namespace App\DataFixtures;

use App\Entity\ComputedMeasure;
use App\Entity\RefereeGroup;
use App\Entity\Rule;
use Doctrine\Common\DataFixtures\DependentFixtureInterface;
use Doctrine\Persistence\ObjectManager;

/**
 * Scoring rules: the default ones (the fixtures
 * truncate the table), then other free rules of the referee.
 */
class RuleFixtures extends DefaultFixture implements DependentFixtureInterface
{
    public const int RULE_COUNT = 6;

    // Rules of each group numbered from 1 in the order below: computed rules, then free rules.
    public function __construct(private readonly FixtureTexts $texts)
    {
    }

    public static function reference(int $groupIndex, int $number): string
    {
        return 'rule_' . $groupIndex . '_' . $number;
    }

    public function load(ObjectManager $manager): void
    {
        foreach (range(0, RefereeGroupFixtures::COUNT - 1) as $groupIndex) {
            $this->loadGroupRules($manager, $groupIndex);
        }

        $manager->flush();
    }

    private function loadGroupRules(ObjectManager $manager, int $groupIndex): void
    {
        $group = $this->getReference(RefereeGroupFixtures::reference($groupIndex), RefereeGroup::class);
        $computedRules = [
            [ComputedMeasure::ValidatedSquares, 100],
            [ComputedMeasure::FourSquareLines, 100],
            [ComputedMeasure::FiveSquareLines, 200],
        ];
        $number = 0;
        foreach ($computedRules as [$computedMeasure, $coefficient]) {
            $rule = new Rule()
                ->setRefereeGroup($group)
                ->setComputedMeasure($computedMeasure)
                ->setCoefficient($coefficient);
            $manager->persist($rule);
            $this->addReference(self::reference($groupIndex, ++$number), $rule);
        }

        $coefficients = [-50, 100, 1];
        foreach ($this->texts->freeRuleNames() as $i => $measure) {
            $coefficient = $coefficients[$i];
            $rule = new Rule()
                ->setRefereeGroup($group)
                ->setMeasure($measure)
                ->setCoefficient($coefficient);
            $manager->persist($rule);
            $this->addReference(self::reference($groupIndex, ++$number), $rule);
        }
    }

    public function getDependencies(): array
    {
        return [RefereeGroupFixtures::class];
    }
}
