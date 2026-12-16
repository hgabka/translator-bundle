<?php

namespace Hgabka\TranslatorBundle\Tests\Translation;

use Doctrine\ORM\EntityManagerInterface;
use Doctrine\ORM\Event\OnFlushEventArgs;
use Doctrine\ORM\Mapping\ClassMetadata;
use Doctrine\ORM\UnitOfWork;
use Hgabka\TranslatorBundle\Entity\Translation;
use Hgabka\TranslatorBundle\Translation\TouchListener;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;
use ReflectionProperty;

#[CoversClass(TouchListener::class)]
final class TouchListenerTest extends TestCase
{
    /**
     * @return iterable<string, array{bool, bool}>
     */
    public static function keys(): iterable
    {
        yield 'existing key' => [false, true];
        yield 'new key' => [true, false];
    }

    #[DataProvider('keys')]
    public function testAChangedTextMovesTheDateOfAnExistingKey(bool $isNew, bool $touched): void
    {
        $translation = new Translation();
        $translation->setText('hu', 'Szia');

        $unitOfWork = $this->createStub(UnitOfWork::class);
        $unitOfWork->method('getScheduledEntityInsertions')->willReturn([]);
        $unitOfWork->method('getScheduledEntityDeletions')->willReturn([]);
        $unitOfWork->method('getScheduledCollectionUpdates')->willReturn([]);
        $unitOfWork->method('getScheduledEntityUpdates')->willReturn([$translation->translate('hu')]);
        $unitOfWork->method('isScheduledForInsert')->willReturn($isNew);

        $entityManager = $this->createStub(EntityManagerInterface::class);
        $entityManager->method('getUnitOfWork')->willReturn($unitOfWork);
        $entityManager->method('getClassMetadata')->willReturn(new ClassMetadata(Translation::class));

        new TouchListener()->onFlush(new OnFlushEventArgs($entityManager));

        // a new key has no dates until the timestampable listener sets them
        self::assertSame($touched, new ReflectionProperty(Translation::class, 'updatedAt')->isInitialized($translation));
    }
}
