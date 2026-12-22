<?php

namespace Hgabka\TranslatorBundle\Import;

use Doctrine\DBAL\Exception\UniqueConstraintViolationException;
use Doctrine\ORM\EntityManagerInterface;
use Doctrine\ORM\Exception\ORMException;
use Hgabka\TranslatorBundle\Repository\TranslationRepository;
use InvalidArgumentException;
use Symfony\Component\DependencyInjection\Attribute\Autowire;
use Symfony\Component\Translation\Exception\ExceptionInterface;
use Symfony\Component\Translation\Loader\YamlFileLoader;
use Symfony\Component\Translation\MessageCatalogue;

use function sprintf;

/**
 * Imports one YAML translation file; its name gives the domain and the locale ("messages.hu.yaml").
 */
final readonly class TranslationFileImporter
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
     * @throws InvalidArgumentException           when the name has no domain and managed locale, or the file cannot be loaded
     * @throws ORMException
     * @throws UniqueConstraintViolationException
     */
    public function import(string $path, bool $force = false): ImportResult
    {
        if (1 !== preg_match('/^(.+)\.([^.]+)\.ya?ml$/', basename($path), $matches) || !in_array($matches[2], $this->locales, true)) {
            throw new InvalidArgumentException(sprintf('The name of "%s" has to be domain.locale.yaml with a managed locale.', basename($path)));
        }
        [, $domain, $locale] = $matches;
        $domain = str_replace(MessageCatalogue::INTL_DOMAIN_SUFFIX, '', $domain);

        try {
            $catalogue = new YamlFileLoader()->load($path, $locale, $domain);
        } catch (ExceptionInterface $exception) {
            throw new InvalidArgumentException($exception->getMessage(), previous: $exception);
        }

        $result = new ImportResult();
        $writer = new TextWriter($this->entityManager, $this->repository, $result, $force, array_map(strval(...), array_keys($this->domains)));
        foreach ($catalogue->all($domain) as $keyword => $text) {
            if ('' !== (string) $text) {
                $writer->write($domain, (string) $keyword, $locale, (string) $text);
            }
        }
        $writer->flush();

        return $result;
    }
}
