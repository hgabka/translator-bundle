<?php

namespace Hgabka\TranslatorBundle\Tests\Export;

use Hgabka\TranslatorBundle\Entity\Translation;
use Hgabka\TranslatorBundle\Export\CsvExporter;
use Hgabka\TranslatorBundle\Export\CsvFormat;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

#[CoversClass(CsvExporter::class)]
#[CoversClass(CsvFormat::class)]
final class CsvTest extends TestCase
{
    /**
     * @return iterable<string, array{string, string}>
     */
    public static function cells(): iterable
    {
        yield 'plain' => ['Hello', 'Hello'];
        yield 'formula' => ['=SUM(A1)', "'=SUM(A1)"];
        yield 'plus' => ['+36 1', "'+36 1"];
        yield 'minus' => ['-1', "'-1"];
        yield 'at' => ['@user', "'@user"];
        yield 'empty' => ['', ''];
    }

    #[DataProvider('cells')]
    public function testProtectAndUnprotectRoundTrip(string $cell, string $protected): void
    {
        self::assertSame($protected, CsvFormat::protect($cell));
        self::assertSame($cell, CsvFormat::unprotect($protected));
    }

    public function testAnOrdinaryApostropheStays(): void
    {
        self::assertSame("'tis", CsvFormat::unprotect("'tis"));
    }

    public function testExport(): void
    {
        $translation = new Translation();
        $translation->domain = 'messages';
        $translation->keyword = 'a.b';
        $translation->description = '-note';
        $translation->setTexts(['hu' => 'Szia, "világ"', 'en' => '=1+1']);

        $csv = new CsvExporter()->export([$translation], ['hu', 'en', 'de']);

        self::assertSame("domain,key,description,hu,en,de\nmessages,a.b,'-note,\"Szia, \"\"világ\"\"\",'=1+1,\n", $csv);
    }
}
