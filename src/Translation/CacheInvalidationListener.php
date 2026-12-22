<?php

namespace Hgabka\TranslatorBundle\Translation;

use Doctrine\Bundle\DoctrineBundle\Attribute\AsDoctrineListener;
use Doctrine\ORM\Event\OnFlushEventArgs;
use Doctrine\ORM\Event\PostFlushEventArgs;
use Doctrine\ORM\Events;
use Doctrine\ORM\PersistentCollection;
use Hgabka\TranslatorBundle\Entity\Translation;
use Hgabka\TranslatorBundle\Entity\TranslationValue;
use LogicException;
use Psr\Cache\InvalidArgumentException;
use Symfony\Component\Filesystem\Exception\IOException;

/**
 * Whatever writes the translations (admin, import, command, application code): the caches are cleared after the
 * flush that touched a Translation or TranslationValue.
 */
#[AsDoctrineListener(event: Events::onFlush)]
#[AsDoctrineListener(event: Events::postFlush)]
final class CacheInvalidationListener
{
    private bool $dirty = false;

    public function __construct(private readonly CacheManager $cacheManager)
    {
    }

    public function onFlush(OnFlushEventArgs $args): void
    {
        $unitOfWork = $args->getObjectManager()->getUnitOfWork();
        $changes = [
            ...$unitOfWork->getScheduledEntityInsertions(),
            ...$unitOfWork->getScheduledEntityUpdates(),
            ...$unitOfWork->getScheduledEntityDeletions(),
            ...$unitOfWork->getScheduledCollectionUpdates(),
            ...$unitOfWork->getScheduledCollectionDeletions(),
        ];
        foreach ($changes as $change) {
            if ($change instanceof Translation
                || $change instanceof TranslationValue
                || ($change instanceof PersistentCollection && $change->getOwner() instanceof Translation)) {
                $this->dirty = true;

                return;
            }
        }
    }

    /**
     * @throws IOException
     * @throws InvalidArgumentException
     * @throws LogicException
     */
    public function postFlush(PostFlushEventArgs $args): void
    {
        if ($this->dirty) {
            $this->dirty = false;
            $this->cacheManager->clear();
        }
    }
}
