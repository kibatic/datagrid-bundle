<?php

namespace Kibatic\DatagridBundle\DependencyInjection;

use Symfony\Bundle\MakerBundle\MakerBundle;
use Symfony\Component\AssetMapper\AssetMapperInterface;
use Symfony\Component\Config\FileLocator;
use Symfony\Component\DependencyInjection\ContainerBuilder;
use Symfony\Component\DependencyInjection\Extension\Extension;
use Symfony\Component\DependencyInjection\Extension\PrependExtensionInterface;
use Symfony\Component\DependencyInjection\Loader\YamlFileLoader;

class KibaticDatagridExtension extends Extension implements PrependExtensionInterface
{
    public function load(array $configs, ContainerBuilder $container): void
    {
        $loader = new YamlFileLoader(
            $container,
            new FileLocator(dirname(__DIR__) . '/Resources/config')
        );
        $loader->load('services.yaml');

        // La commande make:datagrid suppose MakerBundle enregistré, pas seulement installé (Flex l'enregistre en dev seulement).
        if (\in_array(MakerBundle::class, $container->getParameter('kernel.bundles'), true)) {
            $loader->load('maker.yaml');
        }
    }

    public function prepend(ContainerBuilder $container): void
    {
        if ($this->isAssetMapperAvailable($container)) {
            $container->prependExtensionConfig('framework', [
                'asset_mapper' => [
                    'paths' => [
                        __DIR__.'/../../assets/dist' => '@kibatic/datagrid-bundle',
                    ],
                ],
            ]);
        }
    }

    private function isAssetMapperAvailable(ContainerBuilder $container): bool
    {
        if (!interface_exists(AssetMapperInterface::class)) {
            return false;
        }

        $bundlesMetadata = $container->getParameter('kernel.bundles_metadata');

        // Symfony 8 : AssetMapper a son propre bundle.
        if (isset($bundlesMetadata['AssetMapperBundle'])) {
            return true;
        }

        // Symfony 6.3 et 7 : la configuration d'AssetMapper est dans FrameworkBundle.
        if (!isset($bundlesMetadata['FrameworkBundle'])) {
            return false;
        }

        return is_file($bundlesMetadata['FrameworkBundle']['path'].'/Resources/config/asset_mapper.php');
    }
}
