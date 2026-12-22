<?php

namespace Hgabka\TranslatorBundle\Translation;

use DateTimeImmutable;
use Doctrine\Bundle\DoctrineBundle\Attribute\AsDoctrineListener;
use Doctrine\ORM\Event\OnFlushEventArgs;
use Doctrine\ORM\Events;
use Doctrine\ORM\ORMInvalidArgumentException;
use Hgabka\TranslatorBundle\Entity\Translation;
use Hgabka\TranslatorBundle\Entity\TranslationValue;

/**
 * The texts live in TranslationValue, so changing one does not make its Translation dirty: this moves the
 * updatedAt of the key when a text of it is added, changed or removed.
 */
#[AsDoctrineListener(event: Events::onFlush)]
final readonly class TouchListener
{
    /**
     * @throws ORMInvalidArgumentException
     */
    public function onFlush(OnFlushEventArgs $args): void
    {
        $entityManager = $args->getObjectManager();
        $unitOfWork = $entityManager->getUnitOfWork();
        $changes = [
            ...$unitOfWork->getScheduledEntityInsertions(),
            ...$unitOfWork->getScheduledEntityUpdates(),
            ...$unitOfWork->getScheduledEntityDeletions(),
        ];

        $translations = [];
        // a removed value has already lost its key, the changed collection of the key still shows it
        foreach ($unitOfWork->getScheduledCollectionUpdates() as $collection) {
            $owner = $collection->getOwner();
            if ($owner instanceof Translation) {
                $translations[spl_object_id($owner)] = $owner;
            }
        }
        foreach ($changes as $value) {
            if (!$value instanceof TranslationValue) {
                continue;
            }
            $translation = $value->getTranslatable();
            if (null !== $translation) {
                $translations[spl_object_id($translation)] = $translation;
            }
        }
        if ([] === $translations) {
            return;
        }

        $metadata = $entityManager->getClassMetadata(Translation::class);
        $now = new DateTimeImmutable();
        foreach ($translations as $translation) {
            // a new key gets its dates from the timestampable listener, a deleted one needs none
            if ($unitOfWork->isScheduledForInsert($translation) || $unitOfWork->isScheduledForDelete($translation)) {
                continue;
            }
            $translation->setUpdatedAt($now);
            $unitOfWork->recomputeSingleEntityChangeSet($metadata, $translation);
        }
    }
}
