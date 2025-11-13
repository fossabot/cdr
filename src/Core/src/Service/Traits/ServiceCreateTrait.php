<?php

namespace Core\Service\Traits;

trait ServiceCreateTrait
{
    /**
     * @param $item
     * @param mixed $extraData
     * @return object
     */
    public function doCreate($item, mixed $extraData = []): object
    {
        return $this->repository->create($item, $extraData);
    }
}