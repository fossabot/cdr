<?php

namespace Core\Repository\Doctrine\Traits;

use Ramsey\Uuid\Uuid;

/**
 *
 */
trait DoctrineCreateTrait
{
    /**
     * @param object $entity
     * @param mixed $extraData
     * @return object|array|null
     */
    public function create(object $entity, mixed $extraData = []): object|array|null
    {
        $userId = $extraData['userId'] ?? null;
        $currentTime = time();
        $entity->setUuid(Uuid::uuid4()->toString());
        $entity->setCreatedAt($currentTime);
        $entity->setCreatedBy($userId);
        $this->getEntityManager()->persist($entity);
        $this->getEntityManager()->flush();
        $this->getEntityManager()->clear();
        $this->getEntityManager()->flush();
        $this->getEntityManager()->clear();
        return $entity;
    }
}