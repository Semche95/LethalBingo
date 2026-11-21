<?php

declare(strict_types=1);

namespace App\DataFixtures;

use Doctrine\Bundle\FixturesBundle\Fixture;
use Doctrine\Bundle\FixturesBundle\FixtureGroupInterface;

/**
 * Base of the fixtures of the everyday development data set (`just fixtures`),
 * kept apart from the demo data set (`just demo-fixtures`).
 */
abstract class DefaultFixture extends Fixture implements FixtureGroupInterface
{
    public const string GROUP = 'default';

    public static function getGroups(): array
    {
        return [self::GROUP];
    }
}
