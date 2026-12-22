<?php

namespace Hgabka\TranslatorBundle\Export;

use Hgabka\TranslatorBundle\Entity\Translation;
use Symfony\Component\Yaml\Yaml;

/**
 * Translation files as Symfony reads them: one "domain.locale.yaml" per domain and locale, with flat keys. The
 * descriptions have no place in this format.
 */
final readonly class YamlExporter
{
    /**
     * @param iterable<Translation> $translations
     * @param list<string>          $locales
     *
     * @return array<string, string> file name => content
     */
    public function export(iterable $translations, array $locales): array
    {
        $messages = [];
        foreach ($translations as $translation) {
            foreach ($locales as $locale) {
                $text = $translation->getText($locale);
                if (null !== $text) {
                    $messages[$translation->domain . '.' . $locale . '.yaml'][$translation->keyword] = $text;
                }
            }
        }
        ksort($messages);

        return array_map(
            static fn (array $texts): string => Yaml::dump($texts, 2, 4, Yaml::DUMP_MULTI_LINE_LITERAL_BLOCK),
            $messages,
        );
    }
}
