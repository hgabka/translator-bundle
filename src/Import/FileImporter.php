<?php

namespace Hgabka\TranslatorBundle\Import;

use Doctrine\DBAL\Exception\UniqueConstraintViolationException;
use Doctrine\ORM\EntityManagerInterface;
use Doctrine\ORM\Exception\ORMException;
use Hgabka\TranslatorBundle\Repository\TranslationRepository;
use InvalidArgumentException;
use Symfony\Component\DependencyInjection\Attribute\Autowire;
use Symfony\Component\HttpKernel\KernelInterface;
use Symfony\Component\Translation\MessageCatalogue;
use Symfony\Component\Translation\Reader\TranslationReaderInterface;

/**
 * Imports the translation files of the project (and of the configured bundles) into the database.
 */
final readonly class FileImporter
{
    /**
     * @param list<string>          $locales
     * @param list<string>          $bundles
     * @param array<string, string> $domains domain => label; only these are imported
     */
    public function __construct(
        private EntityManagerInterface $entityManager,
        private TranslationRepository $repository,
        private TranslationReaderInterface $reader,
        private KernelInterface $kernel,
        #[Autowire('%kernel.project_dir%')]
        private string $projectDir,
        #[Autowire(param: 'hgabka_translator.locales')]
        private array $locales,
        #[Autowire(param: 'hgabka_translator.import.bundles')]
        private array $bundles,
        #[Autowire(param: 'hgabka_translator.domains')]
        private array $domains,
    ) {
    }

    /**
     * @param bool              $force   overwrite the texts already in the database; otherwise only the missing ones are added
     * @param null|list<string> $bundles the bundles to read besides the project; null: the configured ones
     *
     * @throws InvalidArgumentException           when a bundle is not registered in the kernel
     * @throws ORMException
     * @throws UniqueConstraintViolationException
     */
    public function import(bool $force = false, ?array $bundles = null): ImportResult
    {
        $result = new ImportResult();
        $writer = new TextWriter($this->entityManager, $this->repository, $result, $force, array_map(strval(...), array_keys($this->domains)));

        foreach ($this->directories($bundles ?? $this->bundles) as $directory) {
            foreach ($this->locales as $locale) {
                $catalogue = new MessageCatalogue($locale);
                $this->reader->read($directory, $catalogue);
                foreach ($catalogue->all() as $domain => $messages) {
                    // the intl-icu variants of a domain are the same domain for us
                    $domain = str_replace(MessageCatalogue::INTL_DOMAIN_SUFFIX, '', (string) $domain);
                    foreach ($messages as $keyword => $text) {
                        if ('' !== (string) $text) {
                            $writer->write($domain, (string) $keyword, $locale, (string) $text);
                        }
                    }
                }
            }
        }
        $writer->flush();

        return $result;
    }

    /**
     * @param list<string> $bundles
     *
     * @throws InvalidArgumentException
     *
     * @return list<string> the existing translation directories
     */
    private function directories(array $bundles): array
    {
        $directories = [$this->projectDir . '/translations'];
        foreach ($bundles as $name) {
            $path = $this->kernel->getBundle($name)->getPath();
            $directories[] = $path . '/Resources/translations';
            $directories[] = $path . '/translations';
        }

        return array_values(array_filter($directories, is_dir(...)));
    }
}
