<?php

namespace Kibatic\DatagridBundle\Tests\Twig;

use Kibatic\DatagridBundle\Twig\AppExtension;
use PHPUnit\Framework\TestCase;

class AppExtensionTest extends TestCase
{
    public function testAttributeValuesAreEscaped(): void
    {
        self::assertSame(
            ' data-name="&lt;b&gt;&quot;Acme&quot;&lt;/b&gt;"',
            AppExtension::attributesToHtml(['data-name' => '<b>"Acme"</b>'])
        );
    }

    public function testAttributeNamesAreEscaped(): void
    {
        self::assertSame(
            ' x&quot; onclick=&quot;y="1"',
            AppExtension::attributesToHtml(['x" onclick="y' => '1'])
        );
    }

    public function testBooleanAttributes(): void
    {
        self::assertSame(' hidden', AppExtension::attributesToHtml(['hidden' => true, 'disabled' => false]));
    }

    public function testNonScalarValueIsRejected(): void
    {
        $this->expectException(\LogicException::class);

        AppExtension::attributesToHtml(['data-x' => ['a']]);
    }
}
