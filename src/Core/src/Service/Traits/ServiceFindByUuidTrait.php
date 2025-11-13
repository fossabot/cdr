<?php

namespace Core\Service\Traits;

use Core\Exception\NotFoundEntityException;

trait ServiceFindByUuidTrait
{
    public function doFindByUuid(string $uuid): ?object
    {
        $entity = $this->repository->findByUuid($uuid);
        if (empty($entity)) {
            throw NotFoundEntityException::create(
                'No se ha encontrado el registro solicitado (' . $this->config->getEntitySingle() . ')'
            );
        }
        return $entity;
    }
}
