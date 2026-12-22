<?php

namespace Hgabka\TranslatorBundle\Translation;

use Hgabka\TranslatorBundle\Repository\TranslationRepository;
use Psr\Cache\InvalidArgumentException;
use Symfony\Component\DependencyInjection\Attribute\Autowire;
use Symfony\Contracts\Cache\CacheInterface;
use Symfony\Contracts\Cache\ItemInterface;
use Throwable;

/**
 * The database catalogue of a locale, read through a cache pool.
 *
 * The pool is the service configured in hgabka_translator.cache.pool; pointing it to a Redis (or any other shared)
 * pool needs no code change.
 */
final readonly class CatalogueProvider
{
    public const string KEY_PREFIX = 'hgabka_translator.catalogue.';

    public function __construct(
        private TranslationRepository $repository,
        #[Autowire(service: 'hgabka_translator.cache')]
        private CacheInterface $cache,
        #[Autowire(param: 'hgabka_translator.cache.ttl')]
        private ?int $ttl = null,
    ) {
    }

    /**
     * @return array<string, array<string, string>> domain => keyword => text; empty when the database is not reachable
     */
    public function getCatalogue(string $locale): array
    {
        try {
            return $this->cache->get(self::cacheKey($locale), function (ItemInterface $item) use ($locale): array {
                if (null !== $this->ttl) {
                    $item->expiresAfter($this->ttl);
                }

                return $this->repository->fetchCatalogue($locale);
            });
        } catch (Throwable) {
            // no database yet (build, install, migration): the file translations still work
            return [];
        }
    }

    /**
     * @throws InvalidArgumentException
     */
    public function invalidate(string $locale): void
    {
        $this->cache->delete(self::cacheKey($locale));
    }

    public static function cacheKey(string $locale): string
    {
        return self::KEY_PREFIX . str_replace(['{', '}', '(', ')', '/', '\\', '@', ':'], '_', $locale);
    }
}
