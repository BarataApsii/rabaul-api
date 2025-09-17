<?php

class Router
{
    private array $routes = [];

    public function add(string $method, string $path, callable $handler): void
    {
        $key = strtoupper($method) . ' ' . rtrim($path, '/') ?: '/';
        $this->routes[$key] = $handler;
    }

    public function dispatch(string $method, string $path): void
    {
        $method = strtoupper($method);
        $path = rtrim($path, '/') ?: '/';
        $key = $method . ' ' . $path;

        if (isset($this->routes[$key])) {
            $handler = $this->routes[$key];
            $handler();
            return;
        }

        // Not found
        not_found('Route not found: ' . $method . ' ' . $path);
    }
}
