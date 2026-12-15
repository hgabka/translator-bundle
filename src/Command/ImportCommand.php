<?php

namespace Hgabka\TranslatorBundle\Command;

use Hgabka\TranslatorBundle\Import\FileImporter;
use Symfony\Component\Console\Attribute\AsCommand;
use Symfony\Component\Console\Attribute\Option;
use Symfony\Component\Console\Style\SymfonyStyle;

#[AsCommand(name: 'hgabka:translator:import', description: 'Imports the translation files into the database')]
final readonly class ImportCommand
{
    public function __construct(private FileImporter $importer)
    {
    }

    /**
     * @param null|list<string> $bundle
     */
    public function __invoke(
        SymfonyStyle $io,
        #[Option(description: 'Overwrite the texts already in the database')]
        bool $force = false,
        #[Option(description: 'A bundle to read besides the project (repeatable); default: the configured ones')]
        ?array $bundle = null,
    ): int {
        $result = $this->importer->import($force, [] === $bundle ? null : $bundle);

        $io->success(sprintf('%d created, %d updated, %d left as they were.', $result->created, $result->updated, $result->skipped));

        return 0;
    }
}
