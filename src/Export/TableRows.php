<?php

namespace Hgabka\TranslatorBundle\Export;

use Hgabka\TranslatorBundle\Entity\Translation;

/**
 * The layout shared by the CSV and XLSX export: domain, key, description, then one column per locale.
 */
final class TableRows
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
        yield ['domain', 'key', 'description', ...$locales];
        foreach ($translations as $translation) {
            $row = [$translation->domain, $translation->keyword, $translation->description ?? ''];
            foreach ($locales as $locale) {
                $row[] = $translation->getText($locale) ?? '';
            }
            yield $row;
        }
    }
}
