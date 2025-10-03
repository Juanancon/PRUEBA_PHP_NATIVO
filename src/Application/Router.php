<?php

declare(strict_types=1);

namespace App\Application;

/**
 * Simple Router
 * Handles HTTP routing for the application
 */
class Router
{
    private array $routes = [];
    private array $middlewares = [];

    /**
     * Add a GET route
     */
    public function get(string $path, callable $handler, array $middlewares = []): void
    {
        $this->addRoute('GET', $path, $handler, $middlewares);
    }

    /**
     * Add a POST route
     */
    public function post(string $path, callable $handler, array $middlewares = []): void
    {
        $this->addRoute('POST', $path, $handler, $middlewares);
    }

    /**
     * Add a PUT route
     */
    public function put(string $path, callable $handler, array $middlewares = []): void
    {
        $this->addRoute('PUT', $path, $handler, $middlewares);
    }

    /**
     * Add a DELETE route
     */
    public function delete(string $path, callable $handler, array $middlewares = []): void
    {
        $this->addRoute('DELETE', $path, $handler, $middlewares);
    }

    /**
     * Add a route
     */
    private function addRoute(string $method, string $path, callable $handler, array $middlewares): void
    {
        $this->routes[] = [
            'method' => $method,
            'path' => $path,
            'handler' => $handler,
            'middlewares' => $middlewares,
        ];
    }

    /**
     * Add global middleware
     */
    public function addMiddleware(callable $middleware): void
    {
        $this->middlewares[] = $middleware;
    }

    /**
     * Dispatch the request
     */
    public function dispatch(): void
    {
        $method = $_SERVER['REQUEST_METHOD'];
        $uri = parse_url($_SERVER['REQUEST_URI'], PHP_URL_PATH);

        // Run global middlewares
        foreach ($this->middlewares as $middleware) {
            $middleware();
        }

        foreach ($this->routes as $route) {
            if ($route['method'] !== $method) {
                continue;
            }

            $pattern = $this->convertPathToRegex($route['path']);

            if (preg_match($pattern, $uri, $matches)) {
                array_shift($matches); // Remove full match

                // Run route-specific middlewares
                foreach ($route['middlewares'] as $middleware) {
                    $middleware();
                }

                // Call the handler with parameters
                call_user_func_array($route['handler'], $matches);
                return;
            }
        }

        // No route found
        $this->notFound();
    }

    /**
     * Convert path pattern to regex
     */
    private function convertPathToRegex(string $path): string
    {
        // Convert {id} to (\d+) and {any} to ([^/]+)
        $pattern = preg_replace('/\{(\w+)\}/', '(\d+)', $path);
        return '#^' . $pattern . '$#';
    }

    /**
     * Handle 404 Not Found
     */
    private function notFound(): void
    {
        http_response_code(404);
        header('Content-Type: application/json');
        echo json_encode([
            'success' => false,
            'error' => 'Endpoint not found',
        ]);
    }
}
