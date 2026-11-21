<?php

declare(strict_types=1);

namespace App\Tests\Translation;

use PHPUnit\Framework\TestCase;
use Symfony\Component\Yaml\Yaml;

class TranslationFilesTest extends TestCase
{
    private const string DIRECTORY = __DIR__ . '/../../translations';

    public function testEveryDomainHasTheSameKeysInEnglishAndFrench(): void
    {
        $domains = [];
        foreach (glob(self::DIRECTORY . '/*.{en,fr}.yaml', GLOB_BRACE) ?: [] as $file) {
            [$domain, $locale] = explode('.', basename($file));
            $domains[$domain][$locale] = $this->flattenKeys(Yaml::parseFile($file));
        }

        self::assertNotEmpty($domains);
        foreach ($domains as $domain => $keysByLocale) {
            self::assertArrayHasKey('en', $keysByLocale, $domain . ' has no English file');
            self::assertArrayHasKey('fr', $keysByLocale, $domain . ' has no French file');
            self::assertSame([], array_diff($keysByLocale['en'], $keysByLocale['fr']), $domain . ': keys missing in French');
            self::assertSame([], array_diff($keysByLocale['fr'], $keysByLocale['en']), $domain . ': keys missing in English');
        }
    }

    /**
     * @param array<string, mixed> $messages
     *
     * @return list<string>
     */
    private function flattenKeys(array $messages, string $prefix = ''): array
    {
        $keys = [];
        foreach ($messages as $key => $value) {
            $path = $prefix . $key;
            if (is_array($value)) {
                array_push($keys, ...$this->flattenKeys($value, $path . '.'));
            } else {
                $keys[] = $path;
            }
        }
        sort($keys);

        return $keys;
    }
}
