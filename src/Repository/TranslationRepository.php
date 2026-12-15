<?php

namespace Hgabka\TranslatorBundle\Repository;

use Doctrine\Bundle\DoctrineBundle\Repository\ServiceEntityRepository;
use Doctrine\Persistence\ManagerRegistry;
use Hgabka\TranslatorBundle\Entity\Translation;

/**
 * @extends ServiceEntityRepository<Translation>
 */
class TranslationRepository extends ServiceEntityRepository
{
    public function __construct(ManagerRegistry $registry)
    {
        parent::__construct($registry, Translation::class);
    }

    public function findOneByKey(string $domain, string $keyword): ?Translation
    {
        return $this->findOneBy(['domain' => $domain, 'keyword' => $keyword]);
    }

    /**
     * The whole catalogue of a locale, straight from the database.
     *
     * @return array<string, array<string, string>> domain => keyword => text
     */
    public function fetchCatalogue(string $locale): array
    {
        /** @var list<array{domain: string, keyword: string, text: string}> $rows */
        $rows = $this->getEntityManager()->createQueryBuilder()
            ->select('t.domain AS domain', 't.keyword AS keyword', 'v.text AS text')
            ->from(Translation::class, 't')
            ->innerJoin('t.translations', 'v')
            ->where('v.locale = :locale')
            ->andWhere("v.text IS NOT NULL AND v.text <> ''")
            ->setParameter('locale', $locale)
            ->getQuery()
            ->getArrayResult()
        ;

        $catalogue = [];
        foreach ($rows as $row) {
            $catalogue[$row['domain']][$row['keyword']] = $row['text'];
        }

        return $catalogue;
    }

    /**
     * @return list<string> the domains having at least one key
     */
    public function findDomains(): array
    {
        /** @var list<array{domain: string}> $rows */
        $rows = $this->createQueryBuilder('t')
            ->select('DISTINCT t.domain AS domain')
            ->orderBy('t.domain')
            ->getQuery()
            ->getArrayResult()
        ;

        return array_column($rows, 'domain');
    }
}
