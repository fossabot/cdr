<?php

namespace Core\Service\Traits;

trait ServiceBulkCreateTrait
{
    public function doBulkCreate(array $bulkData, mixed $extraData = []): object|array|null
    {
        return $this->repository->bulkCreate(
            bulkData: $bulkData,
            extraData: $extraData
        );
    }
}
