<?php

declare(strict_types=1);

namespace App\DataFixtures;

use Doctrine\Bundle\FixturesBundle\Fixture;
use Doctrine\Bundle\FixturesBundle\FixtureGroupInterface;

/**
 * Base of the fixtures of the everyday development data set (`just fixtures`,
 * groups `default-en` and `default-fr`), kept apart from the demo data set
 * (`just demo-fixtures`). The language of the texts is the one of the group
 * requested (see FixtureLanguageContext).
 */
abstract class DefaultFixture extends Fixture implements FixtureGroupInterface
{
    public const string SET = 'default';

    public static function getGroups(): array
    {
        return FixtureLanguage::groups(self::SET);
    }
}
