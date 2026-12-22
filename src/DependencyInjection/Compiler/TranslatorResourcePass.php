<?php

namespace Hgabka\TranslatorBundle\DependencyInjection\Compiler;

use Hgabka\TranslatorBundle\DataCollector\TranslationsDataCollector;
use Hgabka\TranslatorBundle\Translation\DatabaseLoader;
use Symfony\Component\DependencyInjection\Compiler\CompilerPassInterface;
use Symfony\Component\DependencyInjection\ContainerBuilder;
use Symfony\Component\DependencyInjection\Definition;
use Symfony\Component\DependencyInjection\Exception\BadMethodCallException;
use Symfony\Component\DependencyInjection\Exception\InvalidArgumentException;
use Symfony\Component\DependencyInjection\Exception\ParameterNotFoundException;
use Symfony\Component\DependencyInjection\Exception\ServiceNotFoundException;
use Symfony\Component\DependencyInjection\Reference;

/**
 * Adds the database resource of every managed locale to the translator. The translator adds its file resources
 * first, so the database overrides them.
 */
final readonly class TranslatorResourcePass implements CompilerPassInterface
{
    /**
     * @throws BadMethodCallException
     * @throws InvalidArgumentException
     * @throws ParameterNotFoundException
     * @throws ServiceNotFoundException
     */
    public function process(ContainerBuilder $container): void
    {
        if (!$container->hasDefinition('translator.default')) {
            return;
        }

        $locales = $container->getParameter('hgabka_translator.locales');
        if ([] === $locales && $container->hasParameter('requiredlocales')) {
            $locales = $container->getParameter('requiredlocales');
        }
        // the projects keep the locales in a "hu|en" string
        if (is_string($locales)) {
            $locales = explode('|', $locales);
        }
        if (!is_array($locales) || [] === $locales) {
            $locales = [$container->getParameter('kernel.default_locale')];
        }
        $locales = array_values(array_unique(array_map(strval(...), $locales)));
        $container->setParameter('hgabka_translator.locales', $locales);

        $translator = $container->getDefinition('translator.default');
        foreach ($locales as $locale) {
            $translator->addMethodCall('addResource', [DatabaseLoader::FORMAT, DatabaseLoader::RESOURCE, $locale]);
        }

        // the toolbar panel needs the translation collector of the profiler
        if ($container->hasDefinition('data_collector.translation')) {
            $collector = new Definition(TranslationsDataCollector::class, [
                new Reference('data_collector.translation'),
                new Reference('hg_translator.admin.translation'),
            ]);
            $collector->addTag('data_collector', ['id' => 'hgabka_translator', 'template' => TranslationsDataCollector::getTemplate()]);
            $container->setDefinition('hg_translator.data_collector', $collector);
        }
    }
}
