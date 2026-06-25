<?php

declare(strict_types=1);

namespace App\Http;

class Router
{
    /** @var array<string, array{pattern: string, handler: callable}[]> */
    private array $routes = [];

    public function add(string $method, string $pattern, callable $handler): void
    {
        $this->routes[$method][] = ['pattern' => $pattern, 'handler' => $handler];
    }

    public function dispatch(string $method, string $uri): void
    {
        $uri = parse_url($uri, PHP_URL_PATH);

        foreach ($this->routes[$method] ?? [] as $route) {
            $regex = '#^' . preg_replace('#\{(\w+)\}#', '([^/]+)', $route['pattern']) . '$#';
            if (preg_match($regex, $uri, $matches)) {
                array_shift($matches);
                ($route['handler'])(...$matches);
                return;
            }
        }

        JsonResponse::send(error: 'Not found', status: 404);
    }
}
