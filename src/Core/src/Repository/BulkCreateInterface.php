<?php

namespace Core\Repository;

interface BulkCreateInterface
{
    public function bulkCreate(array $bulkData, mixed $extraData = []): array|object|null;
}
