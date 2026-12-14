<?php

namespace Kibatic\DatagridBundle\Grid;

use Kibatic\DatagridBundle\Twig\AppExtension;
use Knp\Component\Pager\Pagination\PaginationInterface;
use Symfony\Component\HttpFoundation\Request;

class Grid
{
    /**
     * @var array|Column[]
     */
    private array $columns;
    private array $batchActions;
    private string $batchActionsTokenId;
    private string $batchMethod;
    /**
     * @var string[] Chaîne de thèmes, du plus prioritaire au moins prioritaire.
     */
    private array $themes;
    private $rowAttributesCallback = null;
    private array $filterLayout;

    private Request $request;
    private PaginationInterface $pagination;

    public function __construct(
        array $columns,
        Request $request,
        PaginationInterface $pagination,
        array $themes,
        string $batchActionsTokenId,
        array $batchActions = [],
        string $batchMethod = 'POST',
        ?callable $rowAttributesCallback = null,
        array $filterLayout = [],
    ) {
        $this->columns = $columns;
        $this->request = $request;
        $this->pagination = $pagination;
        $this->batchActions = $batchActions;
        $this->batchMethod = $batchMethod;
        $this->batchActionsTokenId = $batchActionsTokenId;
        $this->themes = $themes;
        $this->rowAttributesCallback = $rowAttributesCallback;
        $this->filterLayout = $filterLayout;
    }

    public function getColumns(): array
    {
        return $this->columns;
    }

    public function getRequest(): Request
    {
        return $this->request;
    }

    /**
     * Colonne de tri demandée, null si le paramètre est absent ou n'est pas une chaîne.
     */
    public function getSortBy(): ?string
    {
        $value = $this->request->query->all()['sort_by'] ?? null;

        return \is_string($value) ? $value : null;
    }

    /**
     * Direction de tri demandée (ASC ou DESC), null si le paramètre est absent ou n'est pas une chaîne.
     */
    public function getSortOrder(): ?string
    {
        $value = $this->request->query->all()['sort_order'] ?? null;

        return \is_string($value) ? GridBuilder::sortDirection($value) : null;
    }

    public function getPagination(): PaginationInterface
    {
        return $this->pagination;
    }

    public function getBatchActions(): array
    {
        return $this->batchActions;
    }

    public function hasBatchActions(): bool
    {
        return !empty($this->batchActions);
    }

    public function getBatchMethod(): string
    {
        return $this->batchMethod;
    }

    public function getBatchActionsTokenId(): string
    {
        return $this->batchActionsTokenId;
    }

    public function getTheme(): string
    {
        if ($this->themes === []) {
            throw new \LogicException('Aucun thème défini : setTheme() requiert au moins un thème.');
        }

        return $this->themes[0];
    }

    /**
     * Chaîne complète de thèmes, du plus prioritaire au moins prioritaire.
     * Sert au fallback de résolution des column types.
     *
     * @return string[]
     */
    public function getThemes(): array
    {
        return $this->themes;
    }

    public function getFilterLayout(): array
    {
        return $this->filterLayout;
    }

    public function getRowAttributes($item, bool $keepAsArray = false): null|array|string
    {
        if (!is_callable($this->rowAttributesCallback)) {
            return null;
        }

        $callback = $this->rowAttributesCallback;
        $attributes = $callback($item);

        if (!is_array($attributes)) {
            return null;
        }

        if ($keepAsArray) {
            return $attributes;
        }

        return AppExtension::attributesToHtml($attributes);
    }
}
