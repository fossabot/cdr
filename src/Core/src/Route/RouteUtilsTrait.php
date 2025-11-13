<?php

declare(strict_types=1);

namespace Core\Route;

use Mezzio\Application;

trait RouteUtilsTrait
{
    public const METHOD_POST_COLLECTION = 'post_collection';
    public const METHOD_POST_ENTITY = 'post_entity';
    public const METHOD_PATCH_ENTITY = 'patch_entity';
    public const METHOD_GET_COLLECTION = 'get_collection';
    public const METHOD_GET_ENTITY = 'get_entity';
    public const METHOD_DELETE_COLLECTION = 'delete_collection';
    public const METHOD_DELETE_ENTITY = 'delete_entity';

    private const UUID = '/{uuid}[/]';

    public function buildRoutes(
        Application $app,
        string      $path,
        string      $middleware,
        string      $module,
        string      $resourceName,
        array       $methods = []
    ): void
    {
        foreach ($methods as $method) {
            if ($method === self::METHOD_POST_ENTITY) {
                $app->post(
                    path: $path,
                    middleware: $middleware,
                    name: $module . '.' . $resourceName . '.entity.post'
                );
            }
            if ($method === self::METHOD_POST_COLLECTION) {
                $app->post(
                    path: $path,
                    middleware: $middleware,
                    name: $module . '.' . $resourceName . '.collection.post'
                );
            }

            if ($method === self::METHOD_GET_ENTITY) {
                $app->get(
                    path: $path . self::UUID,
                    middleware: $middleware,
                    name: $module . '.' . $resourceName . '.entity.get'
                );
            }

            if ($method === self::METHOD_GET_COLLECTION) {
                $app->get(
                    path: $path,
                    middleware: $middleware,
                    name: $module . '.' . $resourceName . '.collection.get'
                );
            }

            if ($method === self::METHOD_PATCH_ENTITY) {
                $app->patch(
                    path: $path . self::UUID,
                    middleware: $middleware,
                    name: $module . '.' . $resourceName . '.entity.patch' // Corregido
                );
            }

            if ($method === self::METHOD_DELETE_ENTITY) {
                $app->delete(
                    path: $path . self::UUID,
                    middleware: $middleware,
                    name: $module . '.' . $resourceName . '.entity.delete' // Corregido
                );
            }
        }
    }
}
