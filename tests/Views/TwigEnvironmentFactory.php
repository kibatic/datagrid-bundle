<?php

namespace Kibatic\DatagridBundle\Tests\Views;

use Kibatic\DatagridBundle\Twig\AppExtension;
use Twig\Environment;
use Twig\Extra\String\StringExtension;
use Twig\Loader\FilesystemLoader;
use Twig\TwigFilter;
use Twig\TwigFunction;

/**
 * Environnement Twig minimal pour rendre les templates du bundle, avec des stubs pour ce que fournit l'application.
 */
final class TwigEnvironmentFactory
{
    public static function create(): Environment
    {
        $loader = new FilesystemLoader();
        $loader->addPath(__DIR__ . '/../../src/Resources/views', 'KibaticDatagrid');
        $loader->addPath(__DIR__ . '/../../src/Resources/views');

        $twig = new Environment($loader, ['strict_variables' => true]);
        $twig->addExtension(new StringExtension());
        $twig->addFilter(new TwigFilter('trans', fn ($value) => (string) $value));
        $twig->addFilter(new TwigFilter('inline_attr', AppExtension::attributesToHtml(...), ['is_safe' => ['html']]));
        $twig->addFunction(new TwigFunction('path', function (string $route, array $params = []): string {
            $id = $params['id'] ?? null;
            unset($params['id']);

            return '/' . $route . ($id !== null ? '/' . $id : '') . ($params ? '?' . http_build_query($params) : '');
        }));
        $twig->addFunction(new TwigFunction('csrf_token', fn (string $id) => 'token'));
        $twig->addFunction(new TwigFunction('knp_pagination_render', fn () => '', ['is_safe' => ['html']]));

        return $twig;
    }
}
