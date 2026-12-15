<?php

namespace Hgabka\TranslatorBundle\Command;

use Hgabka\TranslatorBundle\Translation\CacheManager;
use Symfony\Component\Console\Attribute\AsCommand;
use Symfony\Component\Console\Style\SymfonyStyle;

#[AsCommand(name: 'hgabka:translator:cache:clear', description: 'Clears the cached translation catalogues (cache pool and compiled files)')]
final readonly class ClearCacheCommand
{
    public function __construct(private CacheManager $cacheManager)
    {
    }

    public function __invoke(SymfonyStyle $io): int
    {
        $files = $this->cacheManager->clear();
        $io->success(sprintf('The catalogue cache is cleared (%d compiled files removed).', $files));

        return 0;
    }
}
