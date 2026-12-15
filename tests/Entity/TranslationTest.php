<?php

namespace Hgabka\TranslatorBundle\Tests\Entity;

use Hgabka\TranslatorBundle\Entity\Translation;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\TestCase;

#[CoversClass(Translation::class)]
final class TranslationTest extends TestCase
{
    public function testTextsAreSetAndRead(): void
    {
        $translation = new Translation();
        $translation->setTexts(['hu' => 'Szia', 'en' => 'Hello']);

        self::assertSame('Szia', $translation->getText('hu'));
        self::assertSame(['hu' => 'Szia', 'en' => 'Hello'], $translation->getTexts());
        self::assertNull($translation->getText('de'));
    }

    public function testAnEmptyTextRemovesTheValue(): void
    {
        $translation = new Translation();
        $translation->setText('hu', 'Szia')->setText('hu', '');

        self::assertNull($translation->getText('hu'));
        self::assertSame([], $translation->getTexts());
    }

    public function testASetTextIsOverwritten(): void
    {
        $translation = new Translation();
        $translation->setText('hu', 'Szia')->setText('hu', 'Helló');

        self::assertSame('Helló', $translation->getText('hu'));
    }
}
