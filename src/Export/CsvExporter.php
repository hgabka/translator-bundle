<?php

namespace Hgabka\TranslatorBundle\Export;

use Hgabka\TranslatorBundle\Entity\Translation;
use RuntimeException;

use function sprintf;

/**
 * Columns: domain, key, description, then one column per locale.
 */
final readonly class CsvExporter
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

        foreach (TableRows::of($translations, $locales) as $index => $row) {
            // the header is ours, only the data can look like a formula
            $this->put($stream, 0 === $index ? $row : array_map(CsvFormat::protect(...), $row));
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
