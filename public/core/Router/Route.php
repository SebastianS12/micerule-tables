<?php

class Route{
    public string $controller;
    public string $resource;
    public string $action;
    public string $method;
    public array $params;
    public ?Closure $permission;

    private function __construct(string $controller, string $resource, string $action, string $method, array $params, ?Closure $permission)
    {
        $this->controller = $controller;
        $this->resource = $resource;
        $this->action = $action;
        $this->method = $method;
        $this->params = $params;
        $this->permission = $permission;
    }

    //Reading is public
    public static function get(string $controller, string $resource, string $action, array $params): void
    {
        $router = Router::getInstance();
        $router->addRoute(new self($controller, $resource, $action, 'GET', $params, null));
    }

    public static function post(string $controller, string $resource, string $action, array $params, Closure $permission): void
    {
        $router = Router::getInstance();
        $router->addRoute(new self($controller, $resource, $action, 'POST', $params, $permission));
    }

    public static function put(string $controller, string $resource, string $action, array $params, Closure $permission): void
    {
        $router = Router::getInstance();
        $router->addRoute(new self($controller, $resource, $action, 'PUT', $params, $permission));
    }

    public static function delete(string $controller, string $resource, string $action, array $params, Closure $permission): void
    {
        $router = Router::getInstance();
        $router->addRoute(new self($controller, $resource, $action, 'DELETE', $params, $permission));
    }
}