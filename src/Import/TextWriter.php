<?php

namespace Hgabka\TranslatorBundle\Import;

use Doctrine\DBAL\Exception\UniqueConstraintViolationException;
use Doctrine\ORM\EntityManagerInterface;
use Doctrine\ORM\Exception\ORMException;
use Hgabka\TranslatorBundle\Entity\Translation;
use Hgabka\TranslatorBundle\Repository\TranslationRepository;

/**
 * Shared by the importers: puts a text into the database, creating the key when needed, honouring the force flag.
 * The entities are preloaded in one query; flush() persists everything in one go.
 */
final class TextWriter
{
    /** @var array<string, Translation> */
    private array $translations = [];

    public function __construct(
        private readonly EntityManagerInterface $entityManager,
        private readonly TranslationRepository $repository,
        private readonly ImportResult $result,
        private readonly bool $force,
        /** @var list<string> the domains the import may write; empty: any */
        private readonly array $domains = [],
    ) {
        foreach ($this->repository->createQueryBuilder('t')->addSelect('v')->leftJoin('t.translations', 'v')->getQuery()->getResult() as $translation) {
            $this->translations[self::key($translation->domain, $translation->keyword)] = $translation;
        }
    }

    public function write(string $domain, string $keyword, string $locale, string $text): void
    {
        if ([] !== $this->domains && !in_array($domain, $this->domains, true)) {
            $this->result->skipped();

            return;
        }

        $key = self::key($domain, $keyword);
        $translation = $this->translations[$key] ?? null;
        if (null === $translation) {
            $translation = new Translation();
            $translation->domain = $domain;
            $translation->keyword = $keyword;
            $this->entityManager->persist($translation);
            $this->translations[$key] = $translation;
        }

        $current = $translation->getText($locale);
        if (null === $current) {
            $translation->setText($locale, $text);
            $this->result->created();
        } elseif ($this->force && $current !== $text) {
            $translation->setText($locale, $text);
            $this->result->updated();
        } else {
            $this->result->skipped();
        }
    }

    /**
     * Sets the description of a known key; an existing one is only overwritten with the force flag. Not counted in
     * the result, which is about the texts.
     */
    public function describe(string $domain, string $keyword, string $description): void
    {
        $translation = $this->translations[self::key($domain, $keyword)] ?? null;
        if (null !== $translation && ($this->force || null === $translation->description || '' === $translation->description)) {
            $translation->description = $description;
        }
    }

    /**
     * @throws ORMException
     * @throws UniqueConstraintViolationException
     */
    public function flush(): void
    {
        $this->entityManager->flush();
    }

    private static function key(string $domain, string $keyword): string
    {
        return $domain . "\0" . $keyword;
    }
}
