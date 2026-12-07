<?php

namespace App\Core;

class Router
{
    /** @var array */
    protected $routes = [
        'GET'  => [],
        'POST' => [],
    ];

    public function get($pattern, $handler)
    {
        $this->add('GET', $pattern, $handler);
    }

    public function post($pattern, $handler)
    {
        $this->add('POST', $pattern, $handler);
    }

    protected function add($method, $pattern, $handler)
    {
        $normalized = '/' . trim((string)$pattern, '/');
        if ($normalized === '//') {
            $normalized = '/';
        }
        $this->routes[$method][$normalized] = $handler;
    }

    public function dispatch($method, $requestUri)
    {
        $method = strtoupper((string)$method);
        if ($method === 'HEAD') {
            $method = 'GET';
        }

        $uriPath = parse_url((string)$requestUri, PHP_URL_PATH);
        if ($uriPath === null || $uriPath === false) {
            $uriPath = '/';
        }

        // Strip subdirectory base if deployed in a subfolder
        $scriptDir = str_replace('\\', '/', dirname($_SERVER['SCRIPT_NAME'] ?? ''));
        $scriptDir = rtrim($scriptDir, '/');
        if ($scriptDir !== '' && $scriptDir !== '/' && strpos($uriPath, $scriptDir) === 0) {
            $uriPath = substr($uriPath, strlen($scriptDir));
        }

        $path = '/' . trim($uriPath, '/');
        if ($path === '//') {
            $path = '/';
        }

        if (!isset($this->routes[$method])) {
            $this->render404($path);
            return;
        }

        // Exact route match
        if (isset($this->routes[$method][$path])) {
            $this->invoke($this->routes[$method][$path], []);
            return;
        }

        // Parameterized route match ({id}, {code}, etc.)
        foreach ($this->routes[$method] as $routePattern => $handler) {
            $regex = preg_replace('/\{[a-zA-Z0-9_]+\}/', '([^/]+)', $routePattern);
            if (preg_match('#^' . $regex . '$#', $path, $matches)) {
                array_shift($matches);
                $params = array_map('urldecode', $matches);
                $this->invoke($handler, $params);
                return;
            }
        }

        $this->render404($path);
    }

    protected function invoke($handler, array $params)
    {
        list($controllerName, $action) = explode('@', $handler);
        $class = 'App\\Controllers\\' . $controllerName;
        if (!class_exists($class)) {
            http_response_code(500);
            echo 'Controller not found: ' . esc($class);
            return;
        }

        $controller = new $class();
        if (!method_exists($controller, $action)) {
            http_response_code(500);
            echo 'Action not found: ' . esc($action);
            return;
        }

        call_user_func_array([$controller, $action], $params);
    }

    protected function render404($path)
    {
        http_response_code(404);
        echo view('public/404', [
            'title' => 'Page Not Found',
            'path'  => $path,
        ]);
    }
}
