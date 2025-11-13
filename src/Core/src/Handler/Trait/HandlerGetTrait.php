<?php

namespace Core\Handler\Trait;

use Core\Hydrator\PaginatorHydrator;
use Core\Repository\DbPaginator;
use Exception;
use Psr\Http\Message\ResponseInterface;
use Psr\Http\Message\ServerRequestInterface;

trait HandlerGetTrait
{
    public function doGet(ServerRequestInterface $request): ResponseInterface
    {
        try {
            $uuid = $request->getAttribute('uuid');
            if (!is_null($uuid)) {
                $this->validateUuid($uuid);
                $entity = $this->service->findByUuid($uuid);
                return $this->createResponse($request, $this->hydrator->extract($entity));
            }

            $paginatorInputFilter = $this->prepareQueryParams($request);
            $paginatorHydrator = new PaginatorHydrator();
            $paginator = $paginatorHydrator->hydrate(
                data: $paginatorInputFilter->getValues(),
                object: new DbPaginator()
            );
            $items = $this->collectionHydrator->extract($this->service->fetchAll($paginator));
            return $this->createResponse(
                $request,
                [
                    'total' => $this->service->getTotalRows($paginator),
                    'items_page' => count($items),
                    'items' => $items
                ]
            );
        } catch (Exception $exception) {
            return $this->errorResponse(
                exception: $exception,
                request: $request
            );
        }
    }

    public function doGetEntity(ServerRequestInterface $request): ResponseInterface
    {
        $uuid = $request->getAttribute('uuid');

        $this->validateUuid($uuid);
        $entity = $this->service->findByUuid($uuid);
        return $this->createResponse($request, $this->hydrator->extract($entity));
    }

    public function doGetAll(ServerRequestInterface $request): ResponseInterface
    {
        $paginator = $this->buildPaginatorFromRequest($request);
        $items = $this->collectionHydrator->extract($this->service->fetchAll($paginator));
        return $this->createResponse(
            $request,
            [
                'total' => $this->service->getTotalRows($paginator),
                'items_page' => count($items),
                'items' => $items
            ]
        );
    }

    private function buildPaginatorFromRequest(ServerRequestInterface $request): DbPaginator
    {
        $paginatorInputFilter = $this->prepareQueryParams($request);
        $paginatorHydrator = new PaginatorHydrator();
        return $paginatorHydrator->hydrate(
            data: $paginatorInputFilter->getValues(),
            object: new DbPaginator()
        );
    }

    public function doGetQueryAll(ServerRequestInterface $request): ResponseInterface
    {
        $paginator = $this->buildPaginatorFromRequest($request);

        $items = $this->service->fetchAll($paginator);

        return $this->createResponse(
            $request,
            [
                'total' => $this->service->getTotalRows($paginator),
                'items_page' => count($items),
                'items' => $items
            ]
        );
    }
}
