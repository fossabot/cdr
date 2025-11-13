<?php

namespace Core\Service\Traits;

trait ServiceUpdateTrait
{
    public function doUpdate($old, $new, mixed $extraData = []): ?object
    {
        return $this->repository->update($old, $new, $extraData);
    }
}
