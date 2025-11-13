<?php

namespace Core\Service\Traits;

use Core\Repository\DbPaginator;

trait ServiceFetchAllTrait
{
    public function doFetchAll(DbPaginator $paginator): array|null|object
    {
        return $this->repository->fetchAll($paginator);
    }
}
