<?php

namespace Kibatic\DatagridBundle\Tests\Assets;

use PHPUnit\Framework\TestCase;

/**
 * Les contrôleurs Stimulus ne doivent importer que des dépendances déclarées dans assets/package.json.
 */
class ControllerImportsTest extends TestCase
{
    private const ASSETS = __DIR__ . '/../../assets';

    public function testBareImportsAreDeclaredForImportmapAndEncore(): void
    {
        $package = $this->package();
        $importmap = array_keys($package['symfony']['importmap'] ?? []);
        $peers = array_keys($package['peerDependencies'] ?? []);

        foreach (glob(self::ASSETS . '/dist/*.js') as $file) {
            foreach ($this->bareSpecifiers($file) as $specifier) {
                self::assertContains($specifier, $importmap, basename($file) . ' : ' . $specifier . ' absent de symfony.importmap');
                self::assertContains($specifier, $peers, basename($file) . ' : ' . $specifier . ' absent de peerDependencies');
            }
        }
    }

    public function testEveryControllerIsLazy(): void
    {
        foreach ($this->package()['symfony']['controllers'] as $name => $controller) {
            self::assertSame('lazy', $controller['fetch'], $name . ' : fetch');
            self::assertSame('lazy', $controller['webpackMode'], $name . ' : webpackMode');
        }
    }

    private function package(): array
    {
        return json_decode(file_get_contents(self::ASSETS . '/package.json'), true, flags: JSON_THROW_ON_ERROR);
    }

    /**
     * @return string[] Les imports qui ne sont ni relatifs ni absolus, ramenés au nom du paquet.
     */
    private function bareSpecifiers(string $file): array
    {
        preg_match_all('/^\s*import\s+(?:[^\'"]*?\s+from\s+)?[\'"]([^\'"]+)[\'"]/m', file_get_contents($file), $matches);

        $specifiers = [];
        foreach ($matches[1] as $specifier) {
            if (str_starts_with($specifier, '.') || str_starts_with($specifier, '/')) {
                continue;
            }
            $parts = explode('/', $specifier);
            $specifiers[] = str_starts_with($specifier, '@') ? $parts[0] . '/' . $parts[1] : $parts[0];
        }

        return $specifiers;
    }
}
