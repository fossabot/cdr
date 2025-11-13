<?php

namespace Core\Service\Traits;

use Core\Repository\DbPaginator;

trait ServiceGetTotalRowsTrait
{
    public function getTotalRows(DbPaginator $paginator)
    {
        return $this->repository->getTotalRows($paginator);
    }
}
