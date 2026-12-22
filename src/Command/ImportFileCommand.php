<?php

namespace Hgabka\TranslatorBundle\Command;

use Doctrine\DBAL\Exception\UniqueConstraintViolationException;
use Doctrine\ORM\Exception\ORMException;
use Hgabka\TranslatorBundle\Import\CsvImporter;
use Hgabka\TranslatorBundle\Import\TranslationFileImporter;
use Hgabka\TranslatorBundle\Import\XlsxImporter;
use InvalidArgumentException;
use Symfony\Component\Console\Attribute\Argument;
use Symfony\Component\Console\Attribute\AsCommand;
use Symfony\Component\Console\Attribute\Option;
use Symfony\Component\Console\Style\SymfonyStyle;

use const PATHINFO_EXTENSION;

#[AsCommand(name: 'hgabka:translator:import-file', description: 'Imports a CSV, XLSX or YAML file into the database')]
final readonly class ImportFileCommand
{
    public function __construct(
        private CsvImporter $csvImporter,
        private XlsxImporter $xlsxImporter,
        private TranslationFileImporter $yamlImporter,
    ) {
    }

    /**
     * @throws ORMException
     * @throws UniqueConstraintViolationException
     */
    public function __invoke(
        SymfonyStyle $io,
        #[Argument(description: 'A .csv, .xlsx or domain.locale.yaml file')]
        string $file,
        #[Option(description: 'Overwrite the texts already in the database')]
        bool $force = false,
    ): int {
        if (!is_file($file)) {
            $io->error(sprintf('There is no file "%s".', $file));

            return 1;
        }

        try {
            $result = match (strtolower(pathinfo($file, PATHINFO_EXTENSION))) {
                'csv' => $this->csvImporter->import($file, $force),
                'xlsx' => $this->xlsxImporter->import($file, $force),
                'yaml', 'yml' => $this->yamlImporter->import($file, $force),
                default => throw new InvalidArgumentException('Only csv, xlsx, yaml and yml files can be imported.'),
            };
        } catch (InvalidArgumentException $exception) {
            $io->error($exception->getMessage());

            return 1;
        }

        $io->success(sprintf('%d created, %d updated, %d left as they were.', $result->created, $result->updated, $result->skipped));

        return 0;
    }
}
