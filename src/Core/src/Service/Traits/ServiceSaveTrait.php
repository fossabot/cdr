<?php

namespace Core\Service\Traits;

trait ServiceSaveTrait
{
    /**
     * @param $item
     * @param mixed $extraData
     * @return object
     */
    public function doSave($item, mixed $extraData = []): object
    {
        return $this->repository->save($item, $extraData);
    }
}
