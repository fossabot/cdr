<?php

namespace Core\Service\Traits;

trait ServiceArchiveTrait
{
    public function doArchive($item, mixed $extraData = []): void
    {
        $this->repository->archive($item, $extraData);
    }
}
