<?php

namespace Hgabka\TranslatorBundle\Tests\DependencyInjection;

use Hgabka\TranslatorBundle\HgabkaTranslatorBundle;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\TestCase;
use Symfony\Component\DependencyInjection\ContainerBuilder;
use Symfony\Component\DependencyInjection\Extension\Extension;

#[CoversClass(HgabkaTranslatorBundle::class)]
final class DoctrineMappingTest extends TestCase
{
    public function testTheEntitiesAreMappedWithoutAnAlias(): void
    {
        $container = new ContainerBuilder();
        // the extension that takes the prepended configuration (the bundle only needs one to exist)
        $container->registerExtension(new class() extends Extension {
            public function getAlias(): string
            {
                return 'doctrine';
            }

            public function load(array $configs, ContainerBuilder $container): void
            {
            }
        });

        new HgabkaTranslatorBundle()->getContainerExtension()?->prepend($container);

        $mapping = $container->getExtensionConfig('doctrine')[0]['orm']['mappings']['HgabkaTranslatorBundle'];
        self::assertSame('Hgabka\TranslatorBundle\Entity', $mapping['prefix']);
        // DoctrineBundle 3.4 deprecates the option: the ORM has no entity namespace aliases any more
        self::assertArrayNotHasKey('alias', $mapping);
    }
}
