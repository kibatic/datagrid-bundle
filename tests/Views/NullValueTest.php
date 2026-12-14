<?php

namespace Kibatic\DatagridBundle\Tests\Views;

use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

class NullValueTest extends TestCase
{
    public static function templates(): iterable
    {
        yield 'datetime' => ['column_type/datetime.html.twig', '-'];
        yield 'datetime kibatic' => ['theme/kibatic/column_type/datetime.html.twig', '-'];
        yield 'entity' => ['column_type/entity.html.twig', '-'];
        yield 'boolean kibatic' => ['theme/kibatic/column_type/boolean.html.twig', '—'];
    }

    #[DataProvider('templates')]
    public function testParameterPlaceholder(string $template, string $default): void
    {
        self::assertSame('jamais', $this->text($template, ['null_value' => 'jamais'], []));
        self::assertSame($default, $this->text($template, [], []));
    }

    #[DataProvider('templates')]
    public function testContextPlaceholderStillWorks(string $template, string $default): void
    {
        self::assertSame('n/a', $this->text($template, [], ['null_value' => 'n/a']));
    }

    #[DataProvider('templates')]
    public function testParameterWinsOverContext(string $template, string $default): void
    {
        self::assertSame('jamais', $this->text($template, ['null_value' => 'jamais'], ['null_value' => 'n/a']));
    }

    private function text(string $template, array $parameters, array $context): string
    {
        $twig = TwigEnvironmentFactory::create();

        return trim(strip_tags($twig->render('@KibaticDatagrid/' . $template, $context + ['value' => null, 'parameters' => $parameters + ['route' => 'x']])));
    }
}
