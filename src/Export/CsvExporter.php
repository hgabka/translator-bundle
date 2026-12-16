<?php

namespace Hgabka\TranslatorBundle\Export;

use Hgabka\TranslatorBundle\Entity\Translation;
use RuntimeException;

use function sprintf;

/**
 * Columns: domain, key, description, then one column per locale.
 */
final class CsvExporter
{
    /**
     * @param iterable<Translation> $translations
     * @param list<string>          $locales
     *
     * @throws RuntimeException when the temporary stream cannot be opened
     */
    public function export(iterable $translations, array $locales): string
    {
        $stream = fopen('php://temp', 'w+');
        if (false === $stream) {
            throw new RuntimeException('The temporary stream cannot be opened.');
        }

        $this->put($stream, ['domain', 'key', 'description', ...$locales]);
        foreach ($translations as $translation) {
            $row = [$translation->domain, $translation->keyword, $translation->description ?? ''];
            foreach ($locales as $locale) {
                $row[] = $translation->getText($locale) ?? '';
            }
            $this->put($stream, array_map(CsvFormat::protect(...), $row));
        }

        rewind($stream);
        $content = stream_get_contents($stream);
        fclose($stream);
        if (false === $content) {
            throw new RuntimeException(sprintf('The CSV of %d locales cannot be read back.', count($locales)));
        }

        return $content;
    }

    /**
     * @param resource     $stream
     * @param list<string> $row
     */
    private function put($stream, array $row): void
    {
        fputcsv($stream, $row, CsvFormat::DELIMITER, CsvFormat::ENCLOSURE, CsvFormat::ESCAPE);
    }
}
