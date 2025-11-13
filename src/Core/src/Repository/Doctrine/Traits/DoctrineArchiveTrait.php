<?php

namespace Core\Repository\Doctrine\Traits;

trait DoctrineArchiveTrait
{
    /**
     * @throws \Exception
     */
    public function doArchive(mixed $object, mixed $extraData = []): void
    {
        $object->setDeletedAt(time());
        $object->setDeletedBy($extraData['userId'] ?? null);
        $this->save($object);
    }
}
