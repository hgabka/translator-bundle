<?php

namespace Hgabka\TranslatorBundle\Translation;

use Symfony\Component\DependencyInjection\Attribute\AutoconfigureTag;
use Symfony\Component\Translation\Loader\LoaderInterface;
use Symfony\Component\Translation\MessageCatalogue;

/**
 * Feeds the translations stored in the database into the Symfony translator.
 *
 * It is registered as the "database" loader; the resource is a locale-wide one, so a single resource per locale
 * brings all the domains.
 */
#[AutoconfigureTag('translation.loader', ['alias' => self::FORMAT])]
final readonly class DatabaseLoader implements LoaderInterface
{
    public const string FORMAT = 'database';
    public const string RESOURCE = 'hgabka_translator';

    public function __construct(private CatalogueProvider $provider)
    {
    }

    public function load(mixed $resource, string $locale, string $domain = 'messages'): MessageCatalogue
    {
        $catalogue = new MessageCatalogue($locale);
        foreach ($this->provider->getCatalogue($locale) as $catalogueDomain => $messages) {
            $catalogue->add($messages, (string) $catalogueDomain);
        }

        return $catalogue;
    }
}
