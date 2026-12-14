<?php

namespace Kibatic\DatagridBundle\Tests\DependencyInjection;

use Kibatic\DatagridBundle\DependencyInjection\KibaticDatagridExtension;
use Kibatic\DatagridBundle\Grid\GridBuilder;
use Kibatic\DatagridBundle\Maker\MakeDatagrid;
use PHPUnit\Framework\TestCase;
use Symfony\Component\DependencyInjection\ContainerBuilder;

class KibaticDatagridExtensionTest extends TestCase
{
    public function testMakerCommandIsNotDeclaredWithoutMakerBundle(): void
    {
        self::assertFalse(
            class_exists(\Symfony\Bundle\MakerBundle\MakerBundle::class),
            'symfony/maker-bundle ne doit pas être installé en dev, ce test vérifie son absence.'
        );

        $container = new ContainerBuilder();
        $container->setParameter('kernel.bundles_metadata', []);

        (new KibaticDatagridExtension())->load([], $container);

        self::assertTrue($container->hasDefinition(GridBuilder::class));
        self::assertFalse($container->hasDefinition(MakeDatagrid::class));
    }
}
