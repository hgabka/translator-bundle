<?php

namespace Hgabka\TranslatorBundle\Tests\Translation;

use Hgabka\TranslatorBundle\Repository\TranslationRepository;
use Hgabka\TranslatorBundle\Translation\CacheManager;
use Hgabka\TranslatorBundle\Translation\CatalogueProvider;
use Hgabka\TranslatorBundle\Translation\DatabaseLoader;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\TestCase;
use RuntimeException;
use Symfony\Component\Cache\Adapter\ArrayAdapter;
use Symfony\Component\Filesystem\Filesystem;

#[CoversClass(CatalogueProvider::class)]
#[CoversClass(DatabaseLoader::class)]
#[CoversClass(CacheManager::class)]
final class CatalogueTest extends TestCase
{
    public function testTheLoaderBuildsTheCatalogueAndTheCacheServesIt(): void
    {
        $repository = $this->createMock(TranslationRepository::class);
        $repository->expects(self::once())->method('fetchCatalogue')->with('hu')
            ->willReturn(['messages' => ['a' => 'Szia'], 'admin' => ['b' => 'Admin']]);

        $loader = new DatabaseLoader(new CatalogueProvider($repository, new ArrayAdapter()));

        $first = $loader->load(DatabaseLoader::RESOURCE, 'hu');
        $second = $loader->load(DatabaseLoader::RESOURCE, 'hu');

        self::assertSame('Szia', $first->get('a'));
        self::assertSame('Admin', $first->get('b', 'admin'));
        self::assertSame($first->all(), $second->all());
    }

    public function testAnUnreachableDatabaseGivesAnEmptyCatalogueAndIsNotCached(): void
    {
        $repository = $this->createMock(TranslationRepository::class);
        $repository->expects(self::exactly(2))->method('fetchCatalogue')
            ->willReturnOnConsecutiveCalls($this->throwException(new RuntimeException('no database')), ['messages' => ['a' => 'x']]);

        $provider = new CatalogueProvider($repository, new ArrayAdapter());

        self::assertSame([], $provider->getCatalogue('hu'));
        self::assertSame(['messages' => ['a' => 'x']], $provider->getCatalogue('hu'));
    }

    public function testClearingForcesAReloadAndRemovesTheCompiledFiles(): void
    {
        $repository = $this->createMock(TranslationRepository::class);
        $repository->expects(self::exactly(2))->method('fetchCatalogue')->willReturn(['messages' => ['a' => 'x']]);
        $provider = new CatalogueProvider($repository, new ArrayAdapter());

        $dir = sys_get_temp_dir() . '/hg_translator_' . bin2hex(random_bytes(4));
        mkdir($dir);
        touch($dir . '/catalogue.hu.abc.php');
        touch($dir . '/catalogue.hu.abc.php.meta');
        touch($dir . '/other.txt');

        try {
            $provider->getCatalogue('hu');
            $removed = new CacheManager($provider, ['hu'], $dir)->clear();
            $provider->getCatalogue('hu');

            self::assertSame(2, $removed);
            self::assertFileExists($dir . '/other.txt');
            self::assertFileDoesNotExist($dir . '/catalogue.hu.abc.php');
        } finally {
            new Filesystem()->remove($dir);
        }
    }

    public function testAMissingCacheDirectoryIsNotAnError(): void
    {
        $provider = new CatalogueProvider($this->createStub(TranslationRepository::class), new ArrayAdapter());

        self::assertSame(0, new CacheManager($provider, ['hu'], '/nonexistent/hg_translator')->clear());
    }
}
