<?php

namespace Hgabka\TranslatorBundle\Import;

use Doctrine\ORM\EntityManagerInterface;
use Hgabka\TranslatorBundle\Export\CsvFormat;
use Hgabka\TranslatorBundle\Repository\TranslationRepository;
use InvalidArgumentException;
use Symfony\Component\DependencyInjection\Attribute\Autowire;

use function sprintf;

/**
 * Imports a CSV made by the CsvExporter: domain, key, optional description and locale columns. Empty cells and unmanaged locales are
 * ignored, so an import never deletes anything.
 */
final readonly class CsvImporter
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
     * @throws InvalidArgumentException when the file cannot be read or has no domain and key columns
     */
    public function import(string $path, bool $force = false): ImportResult
    {
        $stream = fopen($path, 'r');
        if (false === $stream) {
            throw new InvalidArgumentException(sprintf('The file "%s" cannot be read.', $path));
        }

        try {
            $header = fgetcsv($stream, null, CsvFormat::DELIMITER, CsvFormat::ENCLOSURE, CsvFormat::ESCAPE);
            if (!is_array($header)) {
                throw new InvalidArgumentException('The CSV is empty.');
            }
            // the BOM of the spreadsheet exports
            $header = array_map(static fn (?string $cell): string => trim(preg_replace('/^\xEF\xBB\xBF/', '', (string) $cell) ?? ''), $header);

            $domainColumn = array_search('domain', $header, true);
            $keyColumn = array_search('key', $header, true);
            if (false === $domainColumn || false === $keyColumn) {
                throw new InvalidArgumentException('The CSV needs "domain" and "key" columns.');
            }
            $descriptionColumn = array_search('description', $header, true);
            $localeColumns = [];
            foreach ($header as $index => $name) {
                if (in_array($name, $this->locales, true)) {
                    $localeColumns[$name] = $index;
                }
            }

            $result = new ImportResult();
            $writer = new TextWriter($this->entityManager, $this->repository, $result, $force, array_map(strval(...), array_keys($this->domains)));
            while (false !== ($row = fgetcsv($stream, null, CsvFormat::DELIMITER, CsvFormat::ENCLOSURE, CsvFormat::ESCAPE))) {
                $domain = trim((string) ($row[$domainColumn] ?? ''));
                $keyword = trim((string) ($row[$keyColumn] ?? ''));
                if ('' === $domain || '' === $keyword) {
                    continue;
                }
                foreach ($localeColumns as $locale => $index) {
                    $text = CsvFormat::unprotect((string) ($row[$index] ?? ''));
                    if ('' !== $text) {
                        $writer->write($domain, $keyword, $locale, $text);
                    }
                }
                if (false !== $descriptionColumn) {
                    // after the texts: it only belongs to a key that exists
                    $description = CsvFormat::unprotect((string) ($row[$descriptionColumn] ?? ''));
                    if ('' !== $description) {
                        $writer->describe($domain, $keyword, $description);
                    }
                }
            }
            $writer->flush();

            return $result;
        } finally {
            fclose($stream);
        }
    }
}
