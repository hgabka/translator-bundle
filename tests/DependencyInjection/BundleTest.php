<?php

namespace Hgabka\TranslatorBundle\Tests\DependencyInjection;

use Hgabka\TranslatorBundle\DependencyInjection\Compiler\TranslatorResourcePass;
use Hgabka\TranslatorBundle\Translation\DatabaseLoader;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\TestCase;
use stdClass;
use Symfony\Component\DependencyInjection\ContainerBuilder;
use Symfony\Component\DependencyInjection\Definition;

#[CoversClass(TranslatorResourcePass::class)]
final class BundleTest extends TestCase
{
    public function testTheConfiguredLocalesGetADatabaseResource(): void
    {
        $container = $this->container(['hgabka_translator.locales' => ['hu', 'en']]);
        new TranslatorResourcePass()->process($container);

        $calls = $container->getDefinition('translator.default')->getMethodCalls();
        self::assertSame([
            ['addResource', [DatabaseLoader::FORMAT, DatabaseLoader::RESOURCE, 'hu']],
            ['addResource', [DatabaseLoader::FORMAT, DatabaseLoader::RESOURCE, 'en']],
        ], $calls);
    }

    public function testWithoutConfigurationTheRequiredLocalesThenTheDefaultLocaleAreUsed(): void
    {
        $container = $this->container(['hgabka_translator.locales' => [], 'requiredlocales' => ['hu', 'de']]);
        new TranslatorResourcePass()->process($container);
        self::assertSame(['hu', 'de'], $container->getParameter('hgabka_translator.locales'));

        $container = $this->container(['hgabka_translator.locales' => [], 'requiredlocales' => 'hu|en']);
        new TranslatorResourcePass()->process($container);
        self::assertSame(['hu', 'en'], $container->getParameter('hgabka_translator.locales'));

        $container = $this->container(['hgabka_translator.locales' => []]);
        new TranslatorResourcePass()->process($container);
        self::assertSame(['hu'], $container->getParameter('hgabka_translator.locales'));
    }

    public function testNoTranslatorNoWork(): void
    {
        $container = new ContainerBuilder();
        new TranslatorResourcePass()->process($container);

        self::assertFalse($container->hasParameter('hgabka_translator.locales'));
    }

    private function container(array $parameters): ContainerBuilder
    {
        $container = new ContainerBuilder();
        $container->setParameter('kernel.default_locale', 'hu');
        foreach ($parameters as $name => $value) {
            $container->setParameter($name, $value);
        }
        $container->setDefinition('translator.default', new Definition(stdClass::class));

        return $container;
    }
}
