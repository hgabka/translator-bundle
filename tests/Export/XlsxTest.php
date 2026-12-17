<?php

namespace Hgabka\TranslatorBundle\Tests\Export;

use Hgabka\TranslatorBundle\Entity\Translation;
use Hgabka\TranslatorBundle\Export\TableRows;
use Hgabka\TranslatorBundle\Export\XlsxExporter;
use Hgabka\TranslatorBundle\Export\YamlExporter;
use PhpOffice\PhpSpreadsheet\Reader\Xlsx;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\TestCase;
use Symfony\Component\Yaml\Yaml;

#[CoversClass(XlsxExporter::class)]
#[CoversClass(YamlExporter::class)]
#[CoversClass(TableRows::class)]
final class XlsxTest extends TestCase
{
    public function testXlsxKeepsEveryCellAsText(): void
    {
        $path = tempnam(sys_get_temp_dir(), 'xlsx');
        file_put_contents($path, new XlsxExporter()->export([$this->translation()], ['hu', 'en']));

        $sheet = new Xlsx()->load($path)->getSheet(0);
        unlink($path);

        self::assertSame(
            [['Domain', 'Key', 'Description', 'Hungarian', 'English'], ['messages', 'a.b', 'note', "első\nmásodik", '=1+1']],
            $sheet->toArray(null, false, false),
        );
        self::assertSame('s', $sheet->getCell('E2')->getDataType());
    }

    public function testYamlGivesAFilePerDomainAndLocale(): void
    {
        $files = new YamlExporter()->export([$this->translation()], ['hu', 'en', 'de']);

        self::assertSame(['messages.en.yaml', 'messages.hu.yaml'], array_keys($files));
        self::assertSame(['a.b' => "első\nmásodik"], Yaml::parse($files['messages.hu.yaml']));
        self::assertSame(['a.b' => '=1+1'], Yaml::parse($files['messages.en.yaml']));
    }

    private function translation(): Translation
    {
        $translation = new Translation();
        $translation->domain = 'messages';
        $translation->keyword = 'a.b';
        $translation->description = 'note';
        $translation->setTexts(['hu' => "első\nmásodik", 'en' => '=1+1']);

        return $translation;
    }
}
