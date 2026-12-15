<?php

namespace Hgabka\TranslatorBundle\Import;

/**
 * Counters of an import: texts created, texts overwritten and texts left as they were.
 */
final class ImportResult
{
    public function __construct(
        public private(set) int $created = 0,
        public private(set) int $updated = 0,
        public private(set) int $skipped = 0,
    ) {
    }

    public function created(): void
    {
        ++$this->created;
    }

    public function updated(): void
    {
        ++$this->updated;
    }

    public function skipped(): void
    {
        ++$this->skipped;
    }
}
