<?php

namespace Kibatic\DatagridBundle\Tests\DependencyInjection;

use Kibatic\DatagridBundle\DependencyInjection\KibaticDatagridExtension;
use Kibatic\DatagridBundle\Grid\GridBuilder;
use Kibatic\DatagridBundle\Maker\MakeDatagrid;
use Symfony\Bundle\MakerBundle\MakerBundle;
use PHPUnit\Framework\TestCase;
use Symfony\Component\DependencyInjection\ContainerBuilder;

class KibaticDatagridExtensionTest extends TestCase
{
    public function testMakerCommandIsNotDeclaredWhenMakerBundleIsNotRegistered(): void
    {
        // MakerBundle absent des bundles enregistrés, même s'il est installé.
        $container = $this->load([]);

        self::assertTrue($container->hasDefinition(GridBuilder::class));
        self::assertFalse($container->hasDefinition(MakeDatagrid::class));
    }

    public function testMakerCommandIsDeclaredWhenMakerBundleIsRegistered(): void
    {
        $container = $this->load([MakerBundle::class => MakerBundle::class]);

        self::assertTrue($container->hasDefinition(MakeDatagrid::class));
    }

    private function load(array $bundles): ContainerBuilder
    {
        $container = new ContainerBuilder();
        $container->setParameter('kernel.bundles', $bundles);
        $container->setParameter('kernel.bundles_metadata', []);

        (new KibaticDatagridExtension())->load([], $container);

        return $container;
    }
}
