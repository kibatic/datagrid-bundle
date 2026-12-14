<?php

namespace Kibatic\DatagridBundle\Tests\Views;

use Twig\Loader\LoaderInterface;
use Twig\Source;

/**
 * Retire les balises <twig:ux:icon> que seul ux-icons sait rendre, pour tester le reste du template.
 */
final class IconStrippingLoader implements LoaderInterface
{
    public function __construct(private readonly LoaderInterface $inner)
    {
    }

    public function getSourceContext(string $name): Source
    {
        $source = $this->inner->getSourceContext($name);

        return new Source(preg_replace('#<twig:ux:icon[^>]*/>#', '', $source->getCode()), $source->getName(), $source->getPath());
    }

    public function getCacheKey(string $name): string
    {
        return 'icon-stripped:' . $this->inner->getCacheKey($name);
    }

    public function isFresh(string $name, int $time): bool
    {
        return $this->inner->isFresh($name, $time);
    }

    public function exists(string $name): bool
    {
        return $this->inner->exists($name);
    }
}
