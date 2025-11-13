<?php

namespace Core\Service\Traits;

trait ServiceFindByUuidsTrait
{
    public function doFindByUuids(array $uuids): mixed
    {
        return $this->repository->findByUuids($uuids);
    }
}
