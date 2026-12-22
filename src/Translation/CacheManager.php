<?php

namespace Hgabka\TranslatorBundle\Translation;

use LogicException;
use Psr\Cache\InvalidArgumentException;
use Symfony\Component\DependencyInjection\Attribute\Autowire;
use Symfony\Component\Filesystem\Exception\IOException;
use Symfony\Component\Filesystem\Filesystem;
use Symfony\Component\Finder\Exception\DirectoryNotFoundException;
use Symfony\Component\Finder\Finder;

/**
 * Keeps the caches in step with the database: the catalogue pool entries and the compiled catalogue files of the
 * Symfony translator. Called after every save, import and delete; also available as command and admin action.
 */
final readonly class CacheManager
{
    /**
     * @param list<string> $locales
     */
    public function __construct(
        private CatalogueProvider $provider,
        #[Autowire(param: 'hgabka_translator.locales')]
        private array $locales,
        #[Autowire('%kernel.cache_dir%/translations')]
        private string $translatorCacheDir,
        private Filesystem $filesystem = new Filesystem(),
    ) {
    }

    /**
     * @throws IOException
     * @throws InvalidArgumentException
     * @throws LogicException
     *
     * @return int the number of removed catalogue files
     */
    public function clear(): int
    {
        foreach ($this->locales as $locale) {
            $this->provider->invalidate($locale);
        }

        return $this->clearCatalogueFiles();
    }

    /**
     * @throws DirectoryNotFoundException
     * @throws IOException
     * @throws LogicException
     */
    private function clearCatalogueFiles(): int
    {
        if (!is_dir($this->translatorCacheDir)) {
            return 0;
        }

        $files = [];
        foreach (Finder::create()->files()->in($this->translatorCacheDir)->name('catalogue.*') as $file) {
            $files[] = $file->getPathname();
        }
        $this->filesystem->remove($files);

        return count($files);
    }
}
