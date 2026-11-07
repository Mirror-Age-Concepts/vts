<?php

declare(strict_types=1);

namespace Vts\Core;

/**
 * Lightweight front-controller router.
 *
 * Route format:  [METHOD(s), '/path/{param}', ControllerClass::class, 'method']
 */
class Router
{
    private array $routes = [];
    private array $middleware = [];

    public function add(array $methods, string $path, string $controller, string $action): void
    {
        $this->routes[] = [
            'methods' => array_map('strtoupper', (array)$methods),
            'path' => $path,
            'controller' => $controller,
            'action' => $action,
        ];
    }

    public function get(string $path, string $controller, string $action): void
    {
        $this->add(['GET'], $path, $controller, $action);
    }

    public function post(string $path, string $controller, string $action): void
    {
        $this->add(['POST'], $path, $controller, $action);
    }

    public function put(string $path, string $controller, string $action): void
    {
        $this->add(['PUT', 'POST'], $path, $controller, $action);
    }

    public function delete(string $path, string $controller, string $action): void
    {
        $this->add(['DELETE', 'POST'], $path, $controller, $action);
    }

    /** Global middleware stack run before route dispatch. */
    public function middleware(callable $callable): void
    {
        $this->middleware[] = $callable;
    }

    public function dispatch(): void
    {
        $method = Request::method();
        $path = Request::path();

        foreach ($this->middleware as $mw) {
            $result = $mw($path, $method);
            if ($result === false) {
                return;
            }
        }

        [$route, $params, $allowed] = $this->resolve($method, $path);

        if ($route !== null) {
            // CSRF applies only to requests that resolve to a real route —
            // a 404/405 must never be blocked by a missing token first.
            Csrf::protect();
            $controller = $route['controller'];
            $instance = new $controller();
            $instance->{$route['action']}(...$params);
            return;
        }

        if ($allowed !== []) {
            // Path exists; the verb does not (Module 02: correct 405 + Allow).
            Response::methodNotAllowed($allowed);
        }

        Response::notFound();
    }

    /**
     * Route-table resolution — pure and independently testable (Module 02).
     *
     * @param string $method incoming HTTP verb
     * @param string $path   normalized request path
     * @return array{/0: ?array route info or null, /1: array named params, /2: string[] verbs matching the path}
     */
    public function resolve(string $method, string $path): array
    {
        $matched = null;
        $matchedParams = [];
        $allowedVerbs = [];

        foreach ($this->routes as $route) {
            $params = $this->match($route['path'], $path);
            if ($params === null) {
                continue;
            }
            if (!in_array($method, $route['methods'], true)) {
                $allowedVerbs = array_merge($allowedVerbs, $route['methods']);
                continue;
            }
            $matched = $route;
            $matchedParams = $params;
            break;
        }

        return [$matched, $matchedParams, array_values(array_unique($allowedVerbs))];
    }

    private function match(string $pattern, string $path): ?array
    {
        $pattern = preg_replace('/\{(\w+)\}/', '(?P<$1>[^/]+)', $pattern);
        if (!preg_match('#^' . $pattern . '$#', $path, $matches)) {
            return null;
        }
        return array_filter($matches, fn($k) => !is_int($k), ARRAY_FILTER_USE_KEY);
    }
}
