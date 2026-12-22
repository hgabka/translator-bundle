<?php

namespace Hgabka\TranslatorBundle\Command;

use Hgabka\TranslatorBundle\Export\CsvExporter;
use Hgabka\TranslatorBundle\Export\XlsxExporter;
use Hgabka\TranslatorBundle\Export\YamlExporter;
use Hgabka\TranslatorBundle\Repository\TranslationRepository;
use RuntimeException;
use Symfony\Component\Console\Attribute\Argument;
use Symfony\Component\Console\Attribute\AsCommand;
use Symfony\Component\Console\Attribute\Option;
use Symfony\Component\Console\Style\SymfonyStyle;
use Symfony\Component\DependencyInjection\Attribute\Autowire;

#[AsCommand(name: 'hgabka:translator:export', description: 'Exports the translations of the database to YAML, CSV or XLSX')]
final readonly class ExportCommand
{
    /**
     * @param list<string> $locales
     */
    public function __construct(
        private TranslationRepository $repository,
        private CsvExporter $csvExporter,
        private XlsxExporter $xlsxExporter,
        private YamlExporter $yamlExporter,
        #[Autowire(param: 'hgabka_translator.locales')]
        private array $locales,
    ) {
    }

    /**
     * @param list<string> $locale
     * @param list<string> $domain
     *
     * @throws RuntimeException
     */
    public function __invoke(
        SymfonyStyle $io,
        #[Argument(description: 'YAML: a directory; CSV and XLSX: a file')]
        string $target,
        #[Option(description: 'yaml, csv or xlsx')]
        string $format = 'yaml',
        #[Option(description: 'Only this locale (repeatable); default: all of them')]
        array $locale = [],
        #[Option(description: 'Only this domain (repeatable); default: all of them')]
        array $domain = [],
    ): int {
        if (!in_array($format, ['yaml', 'csv', 'xlsx'], true)) {
            $io->error('The format has to be yaml, csv or xlsx.');

            return 1;
        }
        $unknown = array_diff($locale, $this->locales);
        if ([] !== $unknown) {
            $io->error(sprintf('Not managed locale: %s', implode(', ', $unknown)));

            return 1;
        }
        $locales = [] === $locale ? $this->locales : $locale;
        $translations = $this->repository->findBy([] === $domain ? [] : ['domain' => $domain], ['domain' => 'ASC', 'keyword' => 'ASC']);

        if ('yaml' === $format) {
            $files = [];
            foreach ($this->yamlExporter->export($translations, $locales) as $name => $content) {
                // a domain must not lead out of the directory
                $files[rtrim($target, '/') . '/' . basename($name)] = $content;
            }
        } else {
            $exporter = 'csv' === $format ? $this->csvExporter : $this->xlsxExporter;
            $files = [$target => $exporter->export($translations, $locales)];
        }

        foreach ($files as $path => $content) {
            $directory = dirname($path);
            if ((!is_dir($directory) && !@mkdir($directory, 0o775, true)) || false === @file_put_contents($path, $content)) {
                $io->error(sprintf('"%s" cannot be written.', $path));

                return 1;
            }
            $io->writeln($path);
        }
        $io->success(sprintf('%d keys exported into %d files.', count($translations), count($files)));

        return 0;
    }
}
