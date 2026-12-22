<?php

namespace Hgabka\TranslatorBundle\Export;

/**
 * The CSV conventions shared by the export and the import. A cell starting with = + - @ (or a control character)
 * would be a formula in a spreadsheet, so the export protects it with a leading apostrophe and the import removes it.
 */
final readonly class CsvFormat
{
    public const string DELIMITER = ',';
    public const string ENCLOSURE = '"';
    public const string ESCAPE = '';
    private const string DANGEROUS = "=+-@\t\r";

    private function __construct()
    {
    }

    public static function protect(string $cell): string
    {
        return '' !== $cell && str_contains(self::DANGEROUS, $cell[0]) ? "'" . $cell : $cell;
    }

    public static function unprotect(string $cell): string
    {
        return strlen($cell) > 1 && "'" === $cell[0] && str_contains(self::DANGEROUS, $cell[1]) ? substr($cell, 1) : $cell;
    }
}
