Kibatic Datagrid Bundle
=======================

Datagrid bundle for Symfony with the following design philosophy : less magic for more flexibility.

It's not the usual one line datagrid generator, it's a more verbose one but we think it's worth it.

Features
--------

- Your entities in a table
- Pagination
- Sortable
- Filterable
- Actions (single & batch)
- Customizable templates
- Only supports Doctrine ORM
- Theme support (Bootstrap 5 included)


Quick start
-----------

### Install the bundle

```bash
composer require kibatic/datagrid-bundle
```

Add this to your `assets/controllers.json` :

```json
{
    "controllers": {
        "@kibatic/datagrid-bundle": {
            "checker": {
                "enabled": true,
                "fetch": "eager"
            }
        }
}
```

You'll most likely also need to enable this twig function : https://twig.symfony.com/doc/2.x/functions/template_from_string.html

It's not a hard dependency but some features shown here also requires you to install `kibatic/ux-bundle` :

```bash
composer require kibatic/ux-bundle
```

If you want to use the default templates styles and you don't have bootstrap css loaded yet, you will need to.
If you're using AssetMapper, you can simply add this to your `assets/app.js` :
```javascript
import 'bootstrap/dist/css/bootstrap.min.css';
```

### Basic usage

You can simply generate a specialized datagrid builder class skeleton using the make command :

```
bin/console make:datagrid
```

Or do everything manually, for example in your controller :

```php
<?php

namespace App\Controller;

use App\Entity\Project;
use App\Repository\ProjectRepository;
use Kibatic\DatagridBundle\Grid\GridBuilder;
use Kibatic\DatagridBundle\Grid\Template;
use Kibatic\DatagridBundle\Grid\Theme;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Annotation\Route;

class ProjectController extends AbstractController
{
    #[Route('/', name: 'app_project_index', methods: ['GET'])]
    public function index(
        ProjectRepository $projectRepository,
        GridBuilder $gridBuilder,
    ): Response {
        // get current user
        $user = $this->getUser();
        
        // create query builder filtered by current user
        $queryBuilder = $projectRepository->createQueryBuilder('p')
            ->where('p.owner = :user')
            ->setParameter('user', $user)
            ->orderBy('p.createdAt', 'DESC');
        ;
        $grid = $gridBuilder
            ->initialize(queryBuilder: $queryBuilder)
            ->addColumn('Name', 'name')
            ->addColumn(
                'Created at',
                'createdAt',
                Template::DATETIME,
                sortable: 'createdAt'
            )
            ->getGrid()
        ;


        return $this->render('project/index.html.twig', [
            'grid' => $grid
        ]);
    }
}
```

Then with Symfony UX handy twig components :

```twig
{% extends 'base.html.twig' %}

{% block body %}
    <h1>Project list</h1>

    <twig:datagrid :grid="grid" />
{% endblock %}
```


Or a more classic twig approach :

```twig
{% extends 'base.html.twig' %}

{% block body %}
    <h1>Project list</h1>

    {% include grid.theme ~ '/datagrid.html.twig' %}
{% endblock %}
```

### Batch actions

```php
$gridBuilder
    // confirmation dialog with the theme's default text
    ->addBatchAction('Export', $this->generateUrl('app_project_export_batch'))
    // no confirmation
    ->addBatchAction('Archive', $this->generateUrl('app_project_archive_batch'), confirm: false)
    // custom confirmation message (and optional title), translated like the label;
    // simple HTML such as <br /> is allowed (it is injected as HTML in the dialog)
    ->addBatchAction(
        'Delete',
        $this->generateUrl('app_project_delete_batch'),
        confirm: 'All the tasks of these projects will also be deleted.<br />Are you sure?',
        confirmTitle: 'Delete projects',
    )
;
```


Documentation
-------------

[Fonctionnement du bundle](docs/fonctionnement.md) : vue d'ensemble (lecture rapide) et référence détaillée (colonnes, filtres, thèmes, actions, rendu).

[Architecture interne](docs/internals.md) : guide du contributeur pour intervenir dans le bundle (pipeline de rendu, invariants, checklists d'intervention).

You can find a more advanced example on [how to generate your datagrid](docs/advanced-example.md).

If you want to customize the pagination, use the knp paginator configuration.

```
# config/packages/knp_paginator.yaml
knp_paginator:
    page_limit: 20   
```

If you're using a datagrid inside a live component (symfony ux), [you'll need to do this](docs/advanced-example.md).

Requirements
------------

- Symfony 6.3, 7 or 8 (cf. `composer.json`)
- PHP 8.1 or higher
- Doctrine ORM

Dependencies
------------

PHP :

- `symfony/ux-twig-component` : `<twig:datagrid>`, `<twig:datagrid-filters>` and the `twig.component` tags.
- `symfony/ux-icons` : the kibatic theme renders its icons with `<twig:ux:icon name="bi:...">`.

JavaScript (declared in `assets/package.json`, added by Flex to the importmap of AssetMapper apps) :

- `sweetalert2` : confirmation dialog of the `batch` controller.
- Turbo frames : only needed by `form-turbo-frame-updater` (realtime filtering).

The Stimulus controllers are loaded lazily.

The batch form of the bootstrap5 theme expects a `confirm` Stimulus controller from the host application.
It is attached to the form (`data-controller="confirm"`) when the selected action asks for a confirmation.
The `<option>` of the selected action carries `data-confirm`, `data-confirm-text` and `data-confirm-title`.
The theme copies the last two to the form as the Stimulus values `confirmTextValue` and `confirmTitleValue`.
On submit, the controller must ask for a confirmation with that title and text (the text may contain simple HTML), then submit the form only if confirmed.
Without text or title, it falls back to its own default messages.

Pagination
----------

A page past the last one follows the `page_out_of_range` option of `knp_paginator` (an empty list by default).
A `page` parameter that is not a positive integer is read as page 1.

Rows per page are best set with `setItemsPerPage()` in the GridBuilder.
Without it, the grid falls back to `knp_paginator.page_limit`.
KnpPaginator also uses that option as the maximum number of pages, so setting it caps the pagination.

Kibatic theme font
------------------

The Sass entry `kibatic/datagrid` serves the Inter font from the bundle.
By default the path to the font files assumes the bundle lives in `packages/`.
For another location (`vendor/` for example), give the fonts folder, relative to the root Sass file, with `$fonts-url` :

```scss
@use 'kibatic/datagrid' with ($fonts-url: '../vendor/kibatic/datagrid-bundle/assets/dist/fonts');
```

Roadmap
-------

- Adding a Flex recipe
