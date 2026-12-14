<?php

namespace Kibatic\DatagridBundle\Tests\Views;

use Kibatic\DatagridBundle\Grid\Column;
use Kibatic\DatagridBundle\Grid\Grid;
use Knp\Bundle\PaginatorBundle\Pagination\SlidingPagination;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;
use Symfony\Component\HttpFoundation\Request;

class SortHeaderTest extends TestCase
{
    public static function tables(): iterable
    {
        yield 'bootstrap5' => ['theme/bootstrap5/datagrid-table.html.twig'];
        yield 'kibatic' => ['theme/kibatic/datagrid-table.html.twig'];
    }

    #[DataProvider('tables')]
    public function testArraySortParametersDoNotBreakTheHeaders(string $template): void
    {
        $html = $this->render($template, ['sort_by' => ['name'], 'sort_order' => ['x']]);

        self::assertStringContainsString('sort_by=name', $html);
        self::assertStringContainsString('sort_order=ASC', $html);
        self::assertStringContainsString('Acme', $html);
    }

    #[DataProvider('tables')]
    public function testSortOrderIsToggled(string $template): void
    {
        $html = $this->render($template, ['sort_by' => 'name', 'sort_order' => 'ASC']);

        self::assertStringContainsString('sort_order=DESC', $html);
    }

    public function testGridExposesTheSanitisedSort(): void
    {
        $grid = $this->grid(['sort_by' => ['name'], 'sort_order' => ['DESC']]);
        self::assertNull($grid->getSortBy());
        self::assertNull($grid->getSortOrder());

        $grid = $this->grid(['sort_by' => 'name', 'sort_order' => 'desc']);
        self::assertSame('name', $grid->getSortBy());
        self::assertSame('DESC', $grid->getSortOrder());
    }

    private function render(string $template, array $query): string
    {
        $twig = TwigEnvironmentFactory::create();
        // Le template kibatic emploie <twig:ux:icon>, fourni par ux-icons dans l'application.
        $twig->setLoader(new IconStrippingLoader($twig->getLoader()));

        return $twig->render('@KibaticDatagrid/' . $template, ['grid' => $this->grid($query)]);
    }

    private function grid(array $query): Grid
    {
        $pagination = new SlidingPagination([]);
        $pagination->setUsedRoute('list');
        $pagination->setItems([(object) ['id' => 1, 'name' => 'Acme']]);
        $pagination->setTotalItemCount(1);

        return new Grid(
            [new Column('Name', fn ($item) => $item->name, sortable: 'name')],
            new Request($query),
            $pagination,
            ['@KibaticDatagrid/theme/bootstrap5'],
            'Tests\\Grid',
        );
    }
}
