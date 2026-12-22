<?php

namespace Hgabka\TranslatorBundle\Import;

use Doctrine\DBAL\Exception\UniqueConstraintViolationException;
use Doctrine\ORM\Exception\ORMException;
use Hgabka\TranslatorBundle\Export\CsvFormat;
use InvalidArgumentException;

use function sprintf;

/**
 * Imports a CSV made by the CsvExporter.
 */
final readonly class CsvImporter
{
    public function __construct(private TableImporter $importer)
    {
    }

    /**
     * @throws InvalidArgumentException           when the file cannot be read or has no domain and key columns
     * @throws ORMException
     * @throws UniqueConstraintViolationException
     */
    public function import(string $path, bool $force = false): ImportResult
    {
        return $this->importer->import($this->rows($path), $force);
    }

    /**
     * @throws InvalidArgumentException
     *
     * @return iterable<list<string>>
     */
    private function rows(string $path): iterable
    {
        $stream = @fopen($path, 'r');
        if (false === $stream) {
            throw new InvalidArgumentException(sprintf('The file "%s" cannot be read.', $path));
        }

        try {
            $first = true;
            while (false !== ($row = fgetcsv($stream, null, CsvFormat::DELIMITER, CsvFormat::ENCLOSURE, CsvFormat::ESCAPE))) {
                $row = array_map(static fn (?string $cell): string => CsvFormat::unprotect((string) $cell), $row);
                if ($first) {
                    // the BOM of the spreadsheet exports
                    $row[0] = preg_replace('/^\xEF\xBB\xBF/', '', $row[0]) ?? '';
                    $first = false;
                }
                yield $row;
            }
        } finally {
            fclose($stream);
        }
    }
}
