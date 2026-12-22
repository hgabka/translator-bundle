<?php

namespace Hgabka\TranslatorBundle\Import;

use Doctrine\DBAL\Exception\UniqueConstraintViolationException;
use Doctrine\ORM\EntityManagerInterface;
use Doctrine\ORM\Exception\ORMException;
use Hgabka\TranslatorBundle\Export\TableRows;
use Hgabka\TranslatorBundle\Repository\TranslationRepository;
use InvalidArgumentException;
use Symfony\Component\DependencyInjection\Attribute\Autowire;

/**
 * Imports the rows of a table (CSV or XLSX): domain, key, optional description and locale columns. A locale column is
 * headed by the English name of the language or by the locale code, the headers are case insensitive. Empty cells and
 * unmanaged locales are ignored, so an import never deletes anything.
 */
final readonly class TableImporter
{
    /**
     * @param list<string>          $locales
     * @param array<string, string> $domains domain => label; only these are imported, empty: any
     */
    public function __construct(
        private EntityManagerInterface $entityManager,
        private TranslationRepository $repository,
        #[Autowire(param: 'hgabka_translator.locales')]
        private array $locales,
        #[Autowire(param: 'hgabka_translator.domains')]
        private array $domains = [],
    ) {
    }

    /**
     * @param iterable<list<string>> $rows the header first
     *
     * @throws InvalidArgumentException           when the table is empty or has no domain and key columns
     * @throws ORMException
     * @throws UniqueConstraintViolationException
     */
    public function import(iterable $rows, bool $force = false): ImportResult
    {
        $domainColumn = $keyColumn = $descriptionColumn = false;
        $localeColumns = [];
        $writer = null;
        $result = new ImportResult();

        foreach ($rows as $row) {
            if (null === $writer) {
                $header = array_map(static fn (string $name): string => mb_strtolower(trim($name)), $row);
                $domainColumn = array_search('domain', $header, true);
                $keyColumn = array_search('key', $header, true);
                if (false === $domainColumn || false === $keyColumn) {
                    throw new InvalidArgumentException('The table needs "domain" and "key" columns.');
                }
                $descriptionColumn = array_search('description', $header, true);
                foreach ($header as $index => $name) {
                    $locale = TableRows::localeOfColumn($name, $this->locales);
                    if (null !== $locale) {
                        $localeColumns[$locale] = $index;
                    }
                }
                $writer = new TextWriter($this->entityManager, $this->repository, $result, $force, array_map(strval(...), array_keys($this->domains)));

                continue;
            }

            $domain = trim($row[$domainColumn] ?? '');
            $keyword = trim($row[$keyColumn] ?? '');
            if ('' === $domain || '' === $keyword) {
                continue;
            }
            foreach ($localeColumns as $locale => $index) {
                $text = $row[$index] ?? '';
                if ('' !== $text) {
                    $writer->write($domain, $keyword, $locale, $text);
                }
            }
            // after the texts: it only belongs to a key that exists
            $description = false !== $descriptionColumn ? ($row[$descriptionColumn] ?? '') : '';
            if ('' !== $description) {
                $writer->describe($domain, $keyword, $description);
            }
        }

        if (null === $writer) {
            throw new InvalidArgumentException('The table is empty.');
        }
        $writer->flush();

        return $result;
    }
}
