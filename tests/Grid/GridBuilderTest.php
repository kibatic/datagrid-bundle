<?php

namespace Kibatic\DatagridBundle\Tests\Grid;

use Doctrine\ORM\EntityManagerInterface;
use Doctrine\ORM\Query;
use Doctrine\ORM\QueryBuilder;
use Kibatic\DatagridBundle\Grid\GridBuilder;
use Knp\Component\Pager\Pagination\PaginationInterface;
use Knp\Component\Pager\PaginatorInterface;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;
use Symfony\Component\DependencyInjection\ParameterBag\ParameterBag;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\RequestStack;

class GridBuilderTest extends TestCase
{
    #[DataProvider('sortDirections')]
    public function testSortDirection(mixed $value, string $expected): void
    {
        self::assertSame($expected, GridBuilder::sortDirection($value));
    }

    public static function sortDirections(): iterable
    {
        yield 'asc minuscule' => ['asc', 'ASC'];
        yield 'DESC' => ['DESC', 'DESC'];
        yield 'desc minuscule' => ['desc', 'DESC'];
        yield 'inconnue' => ['x', 'ASC'];
        yield 'injection' => ['ASC, p.secret', 'ASC'];
        yield 'tableau' => [['DESC'], 'ASC'];
        yield 'null' => [null, 'ASC'];
    }

    #[DataProvider('pageNumbers')]
    public function testPageNumber(mixed $value, int $expected): void
    {
        self::assertSame($expected, GridBuilder::pageNumber($value, 50));
    }

    public static function pageNumbers(): iterable
    {
        yield 'valide' => ['3', 3];
        yield 'texte' => ['abc', 1];
        yield 'zéro' => ['0', 1];
        yield 'négatif' => ['-2', 1];
        yield 'tableau' => [['2'], 1];
        yield 'décalage hors int' => ['999999999999999999', 1];
        yield 'hors int' => ['999999999999999999999', 1];
        yield 'null' => [null, 1];
    }

    public function testUnknownSortOrderNeverReachesTheQuery(): void
    {
        $queryBuilder = $this->createMock(QueryBuilder::class);
        $queryBuilder->expects(self::once())->method('orderBy')->with('p.name', 'ASC');
        $queryBuilder->method('getQuery')->willReturn($this->createQuery());

        $this->build($queryBuilder, ['sort_by' => 'p.name', 'sort_order' => 'x'], $paginator);
    }

    public function testArraySortParametersDoNotFail(): void
    {
        $queryBuilder = $this->createMock(QueryBuilder::class);
        $queryBuilder->expects(self::never())->method('orderBy');
        $queryBuilder->method('getQuery')->willReturn($this->createQuery());

        $this->build($queryBuilder, ['sort_by' => ['p.name'], 'sort_order' => ['DESC'], 'page' => ['2']], $paginator);

        self::assertSame(1, $paginator->arguments[1]);
    }

    public function testPageIsReadFromTheRequest(): void
    {
        $queryBuilder = $this->createStub(QueryBuilder::class);
        $queryBuilder->method('getQuery')->willReturn($this->createQuery());

        $this->build($queryBuilder, ['page' => 'abc'], $paginator);
        self::assertSame(1, $paginator->arguments[1]);

        $this->build($queryBuilder, ['page' => '4'], $paginator);
        self::assertSame(4, $paginator->arguments[1]);
    }

    public function testKnpSortAndFilterParametersAreIgnored(): void
    {
        $queryBuilder = $this->createStub(QueryBuilder::class);
        $queryBuilder->method('getQuery')->willReturn($this->createQuery());

        $query = ['sort' => 'p.secret', 'direction' => 'x', 'filterParam' => 'p.secret', 'filterValue' => 'y'];
        $this->build($queryBuilder, $query, $paginator);

        $options = $paginator->arguments[3];

        // Les noms de paramètres de Knp ne correspondent à aucun paramètre de la requête.
        foreach ([
            PaginatorInterface::SORT_FIELD_PARAMETER_NAME,
            PaginatorInterface::SORT_DIRECTION_PARAMETER_NAME,
            PaginatorInterface::FILTER_FIELD_PARAMETER_NAME,
            PaginatorInterface::FILTER_VALUE_PARAMETER_NAME,
        ] as $option) {
            self::assertArrayHasKey($option, $options);
            self::assertIsString($options[$option]);
            self::assertArrayNotHasKey($options[$option], $query);
        }
        self::assertNull($options[PaginatorInterface::DEFAULT_SORT_FIELD_NAME]);
        self::assertSame('page', $options[PaginatorInterface::PAGE_PARAMETER_NAME]);
    }

    private function createQuery(): Query
    {
        $entityManager = $this->createStub(EntityManagerInterface::class);
        $entityManager->method('getConfiguration')->willReturn(new \Doctrine\ORM\Configuration());

        return new Query($entityManager);
    }

    /**
     * @param-out object{arguments: array} $paginator
     */
    private function build(QueryBuilder $queryBuilder, array $query, ?object &$paginator): void
    {
        $paginator = new class implements PaginatorInterface {
            public array $arguments = [];

            public function paginate(mixed $target, int $page = 1, ?int $limit = null, array $options = []): PaginationInterface
            {
                $this->arguments = [$target, $page, $limit, $options];

                return self::pagination();
            }

            public function subscribe($subscriber): void
            {
            }

            public function unsubscribe($subscriber): void
            {
            }

            private static function pagination(): PaginationInterface
            {
                return (new \ReflectionClass(\Knp\Bundle\PaginatorBundle\Pagination\SlidingPagination::class))->newInstanceWithoutConstructor();
            }
        };

        $request = new Request($query);
        $builder = new GridBuilder(new RequestStack(), $paginator, new ParameterBag(['knp_paginator.page_limit' => 50]));
        $builder
            ->initialize($queryBuilder, null, $request)
            ->addColumn('Name', 'name', sortable: 'p.name')
            ->getGrid();
    }
}
