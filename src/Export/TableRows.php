<?php

namespace Hgabka\TranslatorBundle\Export;

use Hgabka\TranslatorBundle\Entity\Translation;
use Symfony\Component\Intl\Exception\MissingResourceException;
use Symfony\Component\Intl\Locales;

/**
 * The layout shared by the CSV and XLSX export: Domain, Key, Description, then one column per locale, headed by
 * the English name of the language. The header does not depend on the language of the admin, so a file can be imported
 * by anyone.
 */
final readonly class TableRows
{
    private function __construct()
    {
    }

    /**
     * @param iterable<Translation> $translations
     * @param list<string>          $locales
     *
     * @return iterable<list<string>> the header first
     */
    public static function of(iterable $translations, array $locales): iterable
    {
        yield ['Domain', 'Key', 'Description', ...array_map(self::languageName(...), $locales)];
        foreach ($translations as $translation) {
            $row = [$translation->domain, $translation->keyword, $translation->description ?? ''];
            foreach ($locales as $locale) {
                $row[] = $translation->getText($locale) ?? '';
            }
            yield $row;
        }
    }

    /**
     * "Hungarian", "English (United Kingdom)"; the code when it is unknown.
     */
    public static function languageName(string $locale): string
    {
        try {
            return Locales::getName($locale, 'en');
        } catch (MissingResourceException) {
            return $locale;
        }
    }

    /**
     * The locale of a column: its header is the English name of the language or the locale code, in any case.
     *
     * @param list<string> $locales
     */
    public static function localeOfColumn(string $header, array $locales): ?string
    {
        $header = mb_strtolower(trim($header));
        foreach ($locales as $locale) {
            if ($header === mb_strtolower($locale) || $header === mb_strtolower(self::languageName($locale))) {
                return $locale;
            }
        }

        return null;
    }
}
