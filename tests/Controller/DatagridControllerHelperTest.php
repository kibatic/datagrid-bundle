<?php

namespace Kibatic\DatagridBundle\Tests\Controller;

use Kibatic\DatagridBundle\Controller\DatagridControllerHelper;
use PHPUnit\Framework\TestCase;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpKernel\Exception\AccessDeniedHttpException;

class DatagridControllerHelperTest extends TestCase
{
    public function testInvalidStringTokenIsRefused(): void
    {
        $this->expectException(AccessDeniedHttpException::class);

        $this->controller()->check($this->request('wrong'));
    }

    public function testArrayTokenIsRefused(): void
    {
        $this->expectException(AccessDeniedHttpException::class);

        $this->controller()->check($this->request(['valid']));
    }

    public function testMissingTokenIsRefused(): void
    {
        $this->expectException(AccessDeniedHttpException::class);

        $this->controller()->check($this->request(null));
    }

    public function testValidTokenIsAccepted(): void
    {
        $this->controller()->check($this->request('valid'));

        $this->addToAssertionCount(1);
    }

    private function request(mixed $token): Request
    {
        return new Request([], $token === null ? [] : ['_batch_csrf_token' => $token], [], [], [], ['REQUEST_METHOD' => 'POST']);
    }

    private function controller(): object
    {
        return new class {
            use DatagridControllerHelper;

            public function check(Request $request): void
            {
                $this->assertBatchCsrfTokenValid($request, 'MyGridBuilder');
            }

            // Seul le jeton "valid" est accepté.
            protected function isCsrfTokenValid(string $id, ?string $token): bool
            {
                return $id === 'MyGridBuilder' && $token === 'valid';
            }
        };
    }
}
