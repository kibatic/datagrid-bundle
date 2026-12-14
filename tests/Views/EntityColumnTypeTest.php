<?php

namespace Kibatic\DatagridBundle\Tests\Views;

use PHPUnit\Framework\TestCase;
use Twig\Environment;
use Twig\Loader\FilesystemLoader;
use Twig\TwigFunction;

class EntityColumnTypeTest extends TestCase
{
    public function testRendersAPlainLink(): void
    {
        $html = $this->render([
            'value' => new class {
                public int $id = 42;

                public function __toString(): string
                {
                    return 'Acme';
                }
            },
            'parameters' => ['route' => 'x_show', 'class' => 'fw-bold'],
        ]);

        self::assertStringContainsString('<a ', $html);
        self::assertStringContainsString('href="/x/42"', $html);
        self::assertStringContainsString('class="fw-bold"', $html);
        self::assertStringContainsString('Acme', $html);
        self::assertStringNotContainsString('twig:', $html);
    }

    public function testRouteExtraParametersAndTopTarget(): void
    {
        $html = $this->render([
            'value' => new class {
                public int $id = 7;

                public function __toString(): string
                {
                    return 'Acme';
                }
            },
            'parameters' => ['route' => 'x_show', 'route_extra_params' => ['tab' => 'a'], 'frame_target_top' => true],
        ]);

        self::assertStringContainsString('href="/x/7?tab=a"', $html);
        self::assertStringContainsString('target="_top"', $html);
    }

    public function testNullValueRendersThePlaceholder(): void
    {
        self::assertSame('-', trim($this->render(['value' => null, 'parameters' => ['route' => 'x_show']])));
        self::assertSame('n/a', trim($this->render(['value' => null, 'parameters' => ['route' => 'x_show'], 'null_value' => 'n/a'])));
    }

    private function render(array $context): string
    {
        $twig = new Environment(new FilesystemLoader(__DIR__ . '/../../src/Resources/views'), ['strict_variables' => false]);
        $twig->addFunction(new TwigFunction('path', fn (string $route, array $params = []) => '/x/' . $params['id'] . self::query($params)));
        $twig->addFilter(new \Twig\TwigFilter('trans', fn ($value) => (string) $value));

        return $twig->render('column_type/entity.html.twig', $context);
    }

    private static function query(array $params): string
    {
        unset($params['id']);

        return $params ? '?' . http_build_query($params) : '';
    }
}
