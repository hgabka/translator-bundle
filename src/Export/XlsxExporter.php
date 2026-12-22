<?php

namespace Hgabka\TranslatorBundle\Export;

use Hgabka\TranslatorBundle\Entity\Translation;
use PhpOffice\PhpSpreadsheet\Cell\Coordinate;
use PhpOffice\PhpSpreadsheet\Cell\DataType;
use PhpOffice\PhpSpreadsheet\Spreadsheet;
use PhpOffice\PhpSpreadsheet\Writer\Xlsx;
use RuntimeException;

/**
 * Columns as in the CSV. Every cell is written as a string, so a text starting with "=" stays a text.
 */
final readonly class XlsxExporter
{
    /**
     * @param iterable<Translation> $translations
     * @param list<string>          $locales
     *
     * @throws RuntimeException when the temporary file cannot be written or read back
     */
    public function export(iterable $translations, array $locales): string
    {
        $spreadsheet = new Spreadsheet();
        $sheet = $spreadsheet->getActiveSheet();
        $line = 0;
        foreach (TableRows::of($translations, $locales) as $row) {
            ++$line;
            foreach ($row as $column => $value) {
                $sheet->setCellValueExplicit([$column + 1, $line], $value, DataType::TYPE_STRING);
            }
        }

        $columns = 3 + count($locales);
        for ($column = 1; $column <= $columns; ++$column) {
            $letter = Coordinate::stringFromColumnIndex($column);
            $sheet->getColumnDimension($letter)->setWidth($column <= 2 ? 30 : 60);
            $sheet->getStyle($letter . ':' . $letter)->getAlignment()->setWrapText(true)->setVertical('top');
        }
        $sheet->getStyle('A1:' . Coordinate::stringFromColumnIndex($columns) . '1')->getFont()->setBold(true);
        $sheet->freezePane('C2');

        $path = tempnam(sys_get_temp_dir(), 'hg_tr');
        if (false === $path) {
            throw new RuntimeException('The temporary file cannot be created.');
        }

        try {
            new Xlsx($spreadsheet)->save($path);
            $content = file_get_contents($path);
        } finally {
            @unlink($path);
            $spreadsheet->disconnectWorksheets();
        }
        if (false === $content) {
            throw new RuntimeException('The XLSX cannot be read back.');
        }

        return $content;
    }
}
