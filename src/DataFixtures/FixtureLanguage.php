<?php

declare(strict_types=1);

namespace App\DataFixtures;

/**
 * Language of a fixtures set: the group `default-en` loads the usual data set
 * in English, `default-fr` in French; same for `demo-en` and `demo-fr`.
 */
enum FixtureLanguage: string
{
    case En = 'en';
    case Fr = 'fr';

    /**
     * @return list<string> the fixture groups of a data set, one per language
     */
    public static function groups(string $set): array
    {
        return array_map(static fn (self $language): string => $set . '-' . $language->value, self::cases());
    }

    /**
     * Language of a group name such as `default-fr`, null if the group has none.
     */
    public static function fromGroup(string $group): ?self
    {
        $position = strrpos($group, '-');

        return $position === false ? null : self::tryFrom(substr($group, $position + 1));
    }

    public function fakerLocale(): string
    {
        return match ($this) {
            self::En => 'en_US',
            self::Fr => 'fr_FR',
        };
    }
}
