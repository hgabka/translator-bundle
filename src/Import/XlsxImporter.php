<?php

namespace Hgabka\TranslatorBundle\Import;

use Doctrine\DBAL\Exception\UniqueConstraintViolationException;
use Doctrine\ORM\Exception\ORMException;
use InvalidArgumentException;
use PhpOffice\PhpSpreadsheet\Reader\Exception as ReaderException;
use PhpOffice\PhpSpreadsheet\Reader\Xlsx;

use function sprintf;

/**
 * Imports the first sheet of an XLSX made by the XlsxExporter.
 */
final readonly class XlsxImporter
{
    public function __construct(private TableImporter $importer)
    {
    }

    /**
     * @throws InvalidArgumentException           when the file is not an XLSX or has no domain and key columns
     * @throws ORMException
     * @throws UniqueConstraintViolationException
     */
    public function import(string $path, bool $force = false): ImportResult
    {
        $reader = new Xlsx();
        $reader->setReadDataOnly(true);

        try {
            if (!$reader->canRead($path)) {
                throw new InvalidArgumentException(sprintf('The file "%s" is not a readable XLSX.', $path));
            }
            $spreadsheet = $reader->load($path);
        } catch (ReaderException $exception) {
            throw new InvalidArgumentException(sprintf('The file "%s" is not a readable XLSX.', $path), previous: $exception);
        }

        // no formula calculation and no number formatting: the cells are texts
        $rows = $spreadsheet->getSheet(0)->toArray(null, false, false);
        $spreadsheet->disconnectWorksheets();

        return $this->importer->import(
            array_map(static fn (array $row): array => array_values(array_map(static fn (mixed $cell): string => (string) $cell, $row)), $rows),
            $force,
        );
    }
}
