<?php

declare(strict_types=1);

namespace VtsTest;

use Vts\Core\Router;

/**
 * Module 02: Router resolution is pure, so 200/404/405 behavior is
 * independently testable without a web server.
 */
final class RouterTest extends TestCase
{
    private function router(): Router
    {
        $router = new Router();
        $router->get('supporters/{id}', 'VtsTestStubController', 'show');
        $router->post('supporters', 'VtsTestStubController', 'store');
        return $router;
    }

    public function testExactPathMatchResolves(): void
    {
        $router = new Router();
        $router->get('login', 'VtsTestStubController', 'showLogin');
        [$route, $params, $allowed] = $router->resolve('GET', 'login');
        $this->assertNotNull($route);
        $this->assertSame('showLogin', $route['action']);
        $this->assertSame([], $params);
        $this->assertSame([], $allowed);
    }

    public function testParametrizedMatchCapturesNamedParams(): void
    {
        [$route, $params, $allowed] = $this->router()->resolve('GET', 'supporters/42');
        $this->assertNotNull($route);
        $this->assertSame(['id' => '42'], $params);
        $this->assertSame([], $allowed);
    }

    public function testUnknownPathResolvesTo404(): void
    {
        [$route, $params, $allowed] = $this->router()->resolve('GET', 'no-such-path');
        $this->assertNull($route, 'no route must match');
        $this->assertSame([], $allowed, '404 case must not advertise verbs');
    }

    public function testWrongVerbResolvesTo405WithAllowList(): void
    {
        [$route, $params, $allowed] = $this->router()->resolve('GET', 'supporters');
        $this->assertNull($route);
        $this->assertSame(['POST'], $allowed, 'the Allow list must contain verbs that DO match');
    }

    public function testPutAndDeleteIncludePostAlias(): void
    {
        $router = new Router();
        $router->put('thing/{id}', 'VtsTestStubController', 'update');
        $router->delete('thing/{id}', 'VtsTestStubController', 'destroy');
        [, , $allowed] = $router->resolve('GET', 'thing/9');
        $this->assertSame(['PUT', 'POST', 'DELETE'], $allowed, 'verbs must be normalized + deduplicated');
    }
}

/**
 * Stub controller class referenced by RouterTest routes. Only the class
 * reference is validated by Router; methods are never invoked here.
 */
class VtsTestStubController
{
}
