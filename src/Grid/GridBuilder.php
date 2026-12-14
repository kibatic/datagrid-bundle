<?php

namespace Kibatic\DatagridBundle\Grid;

use Doctrine\Common\Collections\Collection;
use Doctrine\ORM\QueryBuilder;
use Knp\Component\Pager\PaginatorInterface;
use Symfony\Component\DependencyInjection\ParameterBag\ParameterBagInterface;
use Symfony\Component\Form\FormInterface;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\RequestStack;
use Symfony\Component\Translation\TranslatableMessage;

class GridBuilder
{
    /**
     * Nom de paramètre que la requête ne peut pas porter : PHP tronque les noms de paramètre au premier octet nul.
     * Donné à KnpPaginator comme nom de ses paramètres de tri et de filtre, il les rend sans effet.
     */
    private const UNREACHABLE_PARAMETER = "\0kibatic-datagrid";

    private QueryBuilder $queryBuilder;
    private ?Request $request;
    private ?FormInterface $filtersForm;
    private ?int $defaultItemsPerPage;
    private ?int $itemsPerPage;
    private $rowAttributesCallback = null;

    /**
     * @var array|Column[]
     */
    private array $columns = [];
    /**
     * @var array|Filter[]
     */
    private array $filters = [];
    private array $batchActions = [];
    private ?string $batchMethod = 'POST';
    /**
     * @var string[] Chaîne de thèmes, du plus prioritaire au moins prioritaire.
     *               Le premier est le thème « structurel » (gabarits de la grille) ;
     *               les suivants servent de fallback pour la résolution des column types.
     */
    private array $themes = ['@KibaticDatagrid/theme/bootstrap5'];
    private ?string $explicitRouteName = null;
    private array $explicitRouteParams = [];
    private string $paginationKey = 'page';

    private ?Grid $grid;

    public function __construct(
        protected readonly RequestStack $requestStack,
        protected PaginatorInterface $paginator,
        ParameterBagInterface $params
    ) {
        $this->paginator = $paginator;
        $this->defaultItemsPerPage = $params->get('knp_paginator.page_limit') ?? 25;
    }

    /**
     * @deprecated
     */
    public function create(QueryBuilder $queryBuilder, Request $request, ?FormInterface $filtersForm = null): self
    {
        return $this->initialize($request, $queryBuilder, $filtersForm);
    }

    public function initialize(QueryBuilder $queryBuilder, ?FormInterface $filtersForm = null, ?Request $request = null): self
    {
        $request ??= $this->requestStack->getMainRequest();

        if ($filtersForm !== null
            && !$filtersForm->isSubmitted()
        ) {
            $filtersForm?->handleRequest($request);
        }

        $this->request = $request;
        $this->queryBuilder = $queryBuilder;
        $this->filtersForm = $filtersForm;

        $this->reset();

        return $this;
    }

    public function reset()
    {
        $this->itemsPerPage = $this->defaultItemsPerPage;
        $this->rowAttributesCallback = null;
        $this->columns = [];
        $this->filters = [];
        $this->batchActions = [];
        $this->batchMethod = 'POST';
        $this->themes = ['@KibaticDatagrid/theme/bootstrap5'];
        $this->explicitRouteName = null;
        $this->explicitRouteParams = [];
        $this->grid = null;
    }

    /**
     * Définit la chaîne de thèmes. Le premier argument est le thème structurel
     * (gabarits de la grille) ; les suivants servent de fallback pour la
     * résolution des column types.
     *
     * Ex. : setTheme(Theme::KIBATIC, Theme::BOOTSTRAP5) rend la grille avec le
     * thème kibatic et récupère les column types manquants depuis bootstrap5.
     */
    public function setTheme(string ...$themes): self
    {
        $this->themes = $themes;

        return $this;
    }

    /**
     * @param string|null $template #Template
     */
    public function addColumn(
        string|TranslatableMessage $name,
        string|callable|null $value = null,
        ?string $template = null,
        array|\Closure $templateParameters = [],
        ?string $sortable = null,
        callable|string|null $sortableQuery = null,
        bool $enabled = true,
        array $headerAttr = [],
    ): self {
        $this->columns[] = new Column(
            $name,
            $value,
            $template,
            $templateParameters,
            $sortable,
            $sortableQuery,
            $enabled,
            $headerAttr,
        );

        return $this;
    }

    public function getColumns(): array
    {
        return array_filter($this->columns, fn(Column $column) => $column->enabled);
    }

    public function getColumn(string $name): Column
    {
        foreach ($this->columns as $column) {
            if ($column->name === $name) {
                return $column;
            }
        }

        throw new \Exception("Column named {$name} not found.");
    }

    public function removeColumn(string|TranslatableMessage $name): self
    {
        foreach ($this->columns as $key => $column) {
            if ($column->name == $name) {
                unset($this->columns[$key]);
            }
        }

        return $this;
    }

    public function addFilter(string $formFieldName, callable $callback, bool $enabled = true, ?string $group = null, bool $hidden = false): self
    {
        $this->filters[] = new Filter($formFieldName, $callback, $enabled, $group, $hidden);

        return $this;
    }

    /**
     * Converts the flat list of filters into a layout array consumed by Twig.
     *
     * Each entry in the returned array represents one "slot" in the filter bar:
     *   - ungrouped filter → one slot with a single field
     *   - grouped filters  → one slot for the whole group, listing all its fields
     *
     * Example output:
     *   [
     *     ['fields' => ['name'],          'group' => null],   // standalone filter
     *     ['fields' => ['dateFrom','dateTo'], 'group' => 'date'], // grouped filters
     *     ['fields' => ['status'],         'group' => null],   // standalone filter
     *   ]
     *
     * Groups are emitted in the order their first member appears, and $processedGroups
     * prevents the same group from being added a second time when the loop reaches
     * subsequent members of that group.
     */
    private function buildFilterLayout(): array
    {
        // Index filters by group (null for ungrouped)
        $grouped = [];
        $hiddenFlags = [];

        foreach ($this->filters as $filter) {
            if (!$filter->enabled) {
                continue;
            }

            $groupKey = $filter->group ?? '*';

            if (!isset($grouped[$groupKey])) {
                $grouped[$groupKey] = [];
                $hiddenFlags[$groupKey] = $filter->hidden;
            }

            $grouped[$groupKey][] = $filter->formFieldName;
        }

        // Convert to layout array
        $layout = [];

        foreach ($grouped as $groupKey => $fields) {
            $group = $groupKey === '*' ? null : $groupKey;
            $layout[] = ['fields' => $fields, 'group' => $group, 'hidden' => $hiddenFlags[$groupKey]];
        }

        return $layout;
    }

    public function removeFilter(string $formFieldName): self
    {
        foreach ($this->filters as $key => $filter) {
            if ($filter->formFieldName === $formFieldName) {
                unset($this->filters[$key]);
            }
        }

        return $this;
    }

    private function applySort(): void
    {
        $query = $this->request->query->all();
        $sortBy = $query['sort_by'] ?? null;
        $direction = self::sortDirection($query['sort_order'] ?? null);

        if ($sortBy === null) {
            return;
        }

        // check if the sortBy param is configured
        foreach ($this->columns as $column) {
            if (!$column->enabled) {
                continue;
            }

            if ($column->sortable !== $sortBy) {
                continue;
            }

            if (is_callable($column->sortableQuery)) {
                $sortCallback = $column->sortableQuery;
                $sortCallback($this->queryBuilder, $direction);
                continue;
            }

            if ($column->sortableQuery !== null) {
                $this->queryBuilder->orderBy($column->sortableQuery, $direction);
                continue;
            }

            $this->queryBuilder->orderBy($column->sortable, $direction);
        }
    }

    /**
     * Direction de tri : ASC ou DESC sans tenir compte de la casse, ASC pour toute autre valeur.
     */
    public static function sortDirection(mixed $value): string
    {
        return \is_string($value) && strtoupper($value) === 'DESC' ? 'DESC' : 'ASC';
    }

    /**
     * Numéro de page : un entier décimal supérieur ou égal à 1 dont le décalage tient dans un int, sinon 1.
     * Une page au-delà de la dernière reste confiée à KnpPaginator.
     */
    public static function pageNumber(mixed $value, int $itemsPerPage): int
    {
        if (\is_int($value)) {
            $value = (string) $value;
        }

        if (!\is_string($value) || !ctype_digit($value)) {
            return 1;
        }

        $page = (int) $value;

        // Une valeur au-delà de PHP_INT_MAX est ramenée à PHP_INT_MAX par (int).
        if ($page < 1 || (string) $page !== ltrim($value, '0')) {
            return 1;
        }

        if ($page - 1 > intdiv(PHP_INT_MAX, max(1, $itemsPerPage))) {
            return 1;
        }

        return $page;
    }

    public function applyFilters(): void
    {
        if (empty($this->filters) ||
            $this->filtersForm === null
        ) {
            return;
        }

        foreach ($this->filters as $filter) {
            if (!$filter->enabled) {
                continue;
            }

            if ($this->filtersForm->has($filter->formFieldName)) {
                $filterField = $this->filtersForm->get($filter->formFieldName);
            } else {
                throw new \Exception("Form field named \"{$filter->formFieldName}\" not found in the filters form of the datagrid.");
            }

            $filterValue = $filterField->getData();

            if (!is_bool($filterValue)
                && empty($filterValue)
                || ($filterValue instanceof Collection && $filterValue->isEmpty())
            ) {
                continue;
            }

            $callback = $filter->callback; // TODO ($f->c)()
            $callback($this->queryBuilder, $filterValue, $this->filtersForm);
        }
    }

    /**
     * @param bool|string|TranslatableMessage $confirm      true/false to enable or disable the confirmation dialog,
     *                                                      or the confirmation message itself (implies true).
     *                                                      The message is translated like the label and may contain simple HTML.
     * @param string|TranslatableMessage|null $confirmTitle title of the confirmation dialog (theme default if null)
     */
    public function addBatchAction(
        string|TranslatableMessage $label,
        string $url,
        bool|string|TranslatableMessage $confirm = true,
        ?string $variant = null,
        ?string $icon = null,
        string|TranslatableMessage|null $confirmTitle = null,
    ): self {
        $confirmMessage = is_bool($confirm) || $confirm === '' ? null : $confirm;

        $this->batchActions[] = [
            'label' => $label,
            'url' => $url,
            'confirm' => $confirm !== false && $confirm !== '',
            'confirmMessage' => $confirmMessage,
            'confirmTitle' => $confirmTitle,
            'variant' => $variant,
            'icon' => $icon,
        ];

        return $this;
    }

    public function setBatchMethod(string $method): self
    {
        $this->batchMethod = $method;

        return $this;
    }

    public function setItemsPerPage(?int $itemsPerPage): self
    {
        $this->itemsPerPage = $itemsPerPage;

        return $this;
    }

    /**
     * Set the query parameter name used for pagination. Default is "page".
     */
    public function setPaginationKey(string $paginationKey): self
    {
        $this->paginationKey = $paginationKey;

        return $this;
    }

    public function setExplicitRoute(string $routeName, array $routeParams = []): self
    {
        $this->explicitRouteName = $routeName;
        $this->explicitRouteParams = $routeParams;

        return $this;
    }

    public function setRowAttributesCallback(callable $callback): self
    {
        $this->rowAttributesCallback = $callback;

        return $this;
    }

    public function getQueryBuilder(): QueryBuilder
    {
        return $this->queryBuilder;
    }

    public function getGrid(bool $forceRecreate = false): Grid
    {
        if ($this->grid === null || $forceRecreate) {
            $this->applySort();
            $this->applyFilters();

            // La même limite sert au contrôle du numéro de page et à la requête.
            $itemsPerPage = $this->itemsPerPage ?? $this->defaultItemsPerPage ?? 25;

            $pagination = $this->paginator->paginate(
                $this->queryBuilder->getQuery(),
                self::pageNumber($this->request->query->all()[$this->paginationKey] ?? null, $itemsPerPage),
                $itemsPerPage,
                [
                    'pageParameterName' => $this->paginationKey,
                    // Le tri et les filtres sont ceux de la grille, pas ceux de KnpPaginator.
                    PaginatorInterface::SORT_FIELD_PARAMETER_NAME => self::UNREACHABLE_PARAMETER,
                    PaginatorInterface::SORT_DIRECTION_PARAMETER_NAME => self::UNREACHABLE_PARAMETER,
                    PaginatorInterface::FILTER_FIELD_PARAMETER_NAME => self::UNREACHABLE_PARAMETER,
                    PaginatorInterface::FILTER_VALUE_PARAMETER_NAME => self::UNREACHABLE_PARAMETER,
                    PaginatorInterface::DEFAULT_SORT_FIELD_NAME => null,
                ]
            );

            if ($this->explicitRouteName) {
                $pagination->setUsedRoute($this->explicitRouteName);

                foreach ($this->explicitRouteParams as $key => $value) {
                    $pagination->setParam($key, $value);
                }
            }

            $this->grid = new Grid(
                $this->getColumns(),
                $this->request,
                $pagination,
                $this->themes,
                $this::class,
                $this->batchActions,
                $this->batchMethod,
                $this->rowAttributesCallback,
                $this->buildFilterLayout(),
            );
        }

        return $this->grid;
    }
}
