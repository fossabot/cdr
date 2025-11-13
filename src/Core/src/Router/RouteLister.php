<?php

namespace Core\Router;

use Mezzio\Router\RouteCollector;

class RouteLister
{
    public function __construct(
        private RouteCollector $routeCollector
    )
    {
    }

    public function getAllRoutes(): array
    {
        $routes = $this->routeCollector->getRoutes();
        $routeList = [];

        foreach ($routes as $route) {
            $routeList[] = [
                    'name' => $route->getName(),
                    'path' => $route->getPath(),
                    'method' => $route->getAllowedMethods(),
                ] + $this->parseRouteName($route->getName());
        }

        return $routeList;
    }

    public function parseRouteName(string $routeName): array
    {
        $parts = explode('.', $routeName);

//        if (count($parts) !== 4) {
//            throw new InvalidArgumentException(
//                'La cadena no tiene el formato esperado de cuatro partes separadas por puntos.'
//            );
//        }

        return [
            'module' => $parts[0],
            'resource' => $parts[1],
            'resourceType' => $parts[2],
            'method' => $parts[3],
        ];
    }

    public function getByModule(string $module = null): array
    {
        $routes = $this->routeCollector->getRoutes();
        $routeList = [];
        $module = $module . '.';
        foreach ($routes as $route) {
            if ($module === null || str_contains($route->getName(), $module)) {
                $routeList[] = [
                        'name' => $route->getName(),
                        'path' => $route->getPath(),
                        'methods' => $route->getAllowedMethods(),
                    ] + $this->parseRouteName($route->getName());
            }
        }
        return $routeList;
    }

    public function treeView($routes)
    {
        $groupedRoutes = array_reduce($routes, function ($carry, $item) {
            $module = $item['module'];
            $resource = $item['resource'];
            $resourceType = $item['resourceType'];
            $method = $item['method'];

            if (!isset($carry[$module])) {
                $carry[$module] = [];
            }
            if (!isset($carry[$module][$resource])) {
                $carry[$module][$resource] = [];
            }
            if (!isset($carry[$module][$resource][$resourceType])) {
                $carry[$module][$resource][$resourceType] = [];
            }
            if (!isset($carry[$module][$resource][$resourceType][$method])) {
                $carry[$module][$resource][$resourceType][$method] = [];
            }

            $carry[$module][$resource][$resourceType][$method][] = $item;

            return $carry;
        }, []);
        return $groupedRoutes;
    }
}
