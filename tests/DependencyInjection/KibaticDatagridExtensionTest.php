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

    public function testAssetPathIsPrependedWithAssetMapperBundle(): void
    {
        // Symfony 8 : AssetMapper a son propre bundle.
        $framework = $this->prepend(['AssetMapperBundle' => ['path' => '/nowhere']]);

        self::assertSame('@kibatic/datagrid-bundle', current($framework[0]['asset_mapper']['paths']));
    }

    public function testAssetPathIsPrependedWithFrameworkBundleConfiguration(): void
    {
        // Symfony 6.3 et 7 : la configuration d'AssetMapper est dans FrameworkBundle.
        $path = sys_get_temp_dir() . '/kibatic-datagrid-' . uniqid();
        mkdir($path . '/Resources/config', recursive: true);
        touch($path . '/Resources/config/asset_mapper.php');

        try {
            $framework = $this->prepend(['FrameworkBundle' => ['path' => $path]]);
        } finally {
            unlink($path . '/Resources/config/asset_mapper.php');
            rmdir($path . '/Resources/config');
            rmdir($path . '/Resources');
            rmdir($path);
        }

        self::assertSame('@kibatic/datagrid-bundle', current($framework[0]['asset_mapper']['paths']));
    }

    public function testAssetPathIsNotPrependedWithoutAssetMapper(): void
    {
        self::assertSame([], $this->prepend(['FrameworkBundle' => ['path' => '/nowhere']]));
        self::assertSame([], $this->prepend([]));
    }

    private function prepend(array $metadata): array
    {
        $container = new ContainerBuilder();
        $container->setParameter('kernel.bundles_metadata', $metadata);

        (new KibaticDatagridExtension())->prepend($container);

        return $container->getExtensionConfig('framework');
    }
}
