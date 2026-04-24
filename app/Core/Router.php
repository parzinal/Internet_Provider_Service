<?php

declare(strict_types=1);

namespace App\Core;

use App\Core\Middleware\MiddlewareInterface;
use RuntimeException;

final class Router
{
    /** @var array<string, array<string, array{handler: mixed, middlewares: array<int, mixed>}>> */
    private array $routes = [];

    public function get(string $path, mixed $handler, array $middlewares = []): void
    {
        $this->add('GET', $path, $handler, $middlewares);
    }

    public function post(string $path, mixed $handler, array $middlewares = []): void
    {
        $this->add('POST', $path, $handler, $middlewares);
    }

    public function add(string $method, string $path, mixed $handler, array $middlewares = []): void
    {
        $normalizedPath = $path === '/' ? '/' : rtrim($path, '/');
        $this->routes[strtoupper($method)][$normalizedPath] = [
            'handler' => $handler,
            'middlewares' => $middlewares,
        ];
    }

    public function dispatch(Request $request): Response
    {
        $methodRoutes = $this->routes[$request->method()] ?? [];
        $route = $methodRoutes[$request->path()] ?? null;

        if ($route === null) {
            return Response::html('<h1>404 Not Found</h1>', 404);
        }

        $handler = $route['handler'];
        $middlewares = $route['middlewares'];

        $pipeline = array_reduce(
            array_reverse($middlewares),
            function (callable $next, mixed $middleware): callable {
                return function (Request $request) use ($middleware, $next): Response {
                    [$className, $params] = $this->resolveMiddleware($middleware);
                    $instance = new $className();

                    if (!$instance instanceof MiddlewareInterface) {
                        throw new RuntimeException($className . ' must implement MiddlewareInterface.');
                    }

                    return $instance->handle($request, $next, ...$params);
                };
            },
            fn (Request $request): Response => $this->invokeHandler($handler, $request)
        );

        return $pipeline($request);
    }

    private function invokeHandler(mixed $handler, Request $request): Response
    {
        if (is_callable($handler)) {
            $result = $handler($request);
            return $result instanceof Response ? $result : Response::html((string) $result);
        }

        if (is_array($handler) && count($handler) === 2) {
            [$class, $method] = $handler;
            $controller = new $class();
            $result = $controller->{$method}($request);
            return $result instanceof Response ? $result : Response::html((string) $result);
        }

        throw new RuntimeException('Invalid route handler definition.');
    }

    /** @return array{0: class-string, 1: array<int, mixed>} */
    private function resolveMiddleware(mixed $middleware): array
    {
        if (is_string($middleware)) {
            return [$middleware, []];
        }

        if (is_array($middleware) && isset($middleware[0]) && is_string($middleware[0])) {
            $params = isset($middleware[1]) && is_array($middleware[1]) ? $middleware[1] : [];
            return [$middleware[0], $params];
        }

        throw new RuntimeException('Invalid middleware definition.');
    }
}
