<?php

namespace Hgabka\TranslatorBundle;

use Hgabka\TranslatorBundle\DependencyInjection\Compiler\TranslatorResourcePass;
use InvalidArgumentException;
use Symfony\Component\Config\Definition\Configurator\DefinitionConfigurator;
use Symfony\Component\DependencyInjection\Compiler\PassConfig;
use Symfony\Component\DependencyInjection\ContainerBuilder;
use Symfony\Component\DependencyInjection\Loader\Configurator\ContainerConfigurator;
use Symfony\Component\HttpKernel\Bundle\AbstractBundle;

class HgabkaTranslatorBundle extends AbstractBundle
{
    protected string $extensionAlias = 'hgabka_translator';

    /**
     * @throws InvalidArgumentException
     */
    public function configure(DefinitionConfigurator $definition): void
    {
        $definition->rootNode()
            ->children()
                ->arrayNode('locales')
                    ->info('The managed locales; empty: the "requiredlocales" parameter, then the default locale')
                    ->scalarPrototype()->end()
                    ->defaultValue([])
                ->end()
                ->arrayNode('list')
                    ->addDefaultsIfNotSet()
                    ->children()
                        ->arrayNode('default_locales')
                            ->info('The locale columns shown in the list by default (the editor can change it); empty: all of them up to 3 locales, otherwise the first 3')
                            ->scalarPrototype()->end()
                            ->defaultValue([])
                        ->end()
                    ->end()
                ->end()
                ->arrayNode('domains')
                    // the domain names are used as they are ("app-admin"): a dash in a key stays a dash
                    ->normalizeKeys(false)
                    ->info('The domains the editors can choose from: domain => label (shown in the admin, a translation key of the messages domain). Imports only touch these.')
                    ->useAttributeAsKey('name')
                    ->scalarPrototype()->end()
                    ->defaultValue(['messages' => 'hg_translator.domain.messages'])
                ->end()
                ->arrayNode('api')
                    ->info('The headless JSON API (the routes are opt-in: config/routing_api.yaml)')
                    ->addDefaultsIfNotSet()
                    ->children()
                        ->arrayNode('domains')
                            ->info('The translation domains anybody may read')
                            ->scalarPrototype()->end()
                            ->defaultValue([])
                        ->end()
                    ->end()
                ->end()
                ->arrayNode('cache')
                    ->addDefaultsIfNotSet()
                    ->children()
                        ->scalarNode('pool')
                            ->info('Service id of the cache pool of the database catalogues (any Symfony cache pool: filesystem, Redis, ...)')
                            ->defaultValue('cache.app')
                            ->cannotBeEmpty()
                        ->end()
                        ->integerNode('ttl')
                            ->info('Lifetime of a cached catalogue in seconds; null: until it is cleared')
                            ->defaultNull()
                            ->min(1)
                        ->end()
                    ->end()
                ->end()
                ->arrayNode('import')
                    ->addDefaultsIfNotSet()
                    ->children()
                        ->arrayNode('bundles')
                            ->info('Bundle names whose translation files are imported besides the translations directory of the project')
                            ->scalarPrototype()->end()
                            ->defaultValue([])
                        ->end()
                    ->end()
                ->end()
            ->end()
        ;
    }

    /**
     * @param array<string, mixed> $config
     */
    public function loadExtension(array $config, ContainerConfigurator $container, ContainerBuilder $builder): void
    {
        $container->parameters()
            ->set('hgabka_translator.locales', $config['locales'])
            ->set('hgabka_translator.api.domains', $config['api']['domains'])
            ->set('hgabka_translator.domains', $config['domains'])
            ->set('hgabka_translator.list.default_locales', $config['list']['default_locales'])
            ->set('hgabka_translator.cache.ttl', $config['cache']['ttl'])
            ->set('hgabka_translator.import.bundles', $config['import']['bundles'])
        ;
        $container->services()->alias('hgabka_translator.cache', $config['cache']['pool']);

        $container->import('../config/services.php');
    }

    public function prependExtension(ContainerConfigurator $container, ContainerBuilder $builder): void
    {
        $container->extension('doctrine', [
            'orm' => [
                'mappings' => [
                    'HgabkaTranslatorBundle' => [
                        'type' => 'attribute',
                        'is_bundle' => false,
                        'dir' => __DIR__ . '/Entity',
                        'prefix' => 'Hgabka\TranslatorBundle\Entity',
                    ],
                ],
            ],
        ]);
    }

    public function build(ContainerBuilder $container): void
    {
        parent::build($container);

        // before the ProfilerPass of the FrameworkBundle, which collects the data_collector tagged services
        $container->addCompilerPass(new TranslatorResourcePass(), PassConfig::TYPE_BEFORE_OPTIMIZATION, 10);
    }
}
