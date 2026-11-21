<?php

declare(strict_types=1);

namespace App\DataFixtures;

/**
 * Language of the fixtures being loaded, set from the requested group by
 * FixtureLanguageListener. English when nothing sets it.
 */
final class FixtureLanguageContext
{
    private FixtureLanguage $language = FixtureLanguage::En;

    public function get(): FixtureLanguage
    {
        return $this->language;
    }

    public function set(FixtureLanguage $language): void
    {
        $this->language = $language;
    }
}
