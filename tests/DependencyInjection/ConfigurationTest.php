<?php

namespace Hgabka\TranslatorBundle\Tests\DependencyInjection;

use Hgabka\TranslatorBundle\HgabkaTranslatorBundle;
use PHPUnit\Framework\TestCase;
use Symfony\Component\DependencyInjection\ContainerBuilder;

/**
 * @coversNothing
 */
final class ConfigurationTest extends TestCase
{
    public function testTheNamesOfTheDomainsKeepTheirDashes(): void
    {
        $container = new ContainerBuilder();
        // the domain names are used as they are: a dash in the key must not turn into an underscore
        new HgabkaTranslatorBundle()->getContainerExtension()?->load([['domains' => ['messages' => 'frontend', 'app-admin' => 'the admin', 'sonata-admin' => 'sonata']]], $container);

        self::assertSame(['messages' => 'frontend', 'app-admin' => 'the admin', 'sonata-admin' => 'sonata'], $container->getParameter('hgabka_translator.domains'));
    }
}
