<?php

namespace Core\Repository\Doctrine\Traits;

use Ramsey\Uuid\Uuid;

/**
 * Trait for bulk creating entities using Doctrine ORM.
 *
 * @psalm-trait
 */
trait DoctrineBulkCreateTrait
{
    /**
     * Creates and persists multiple entities from an array of data.
     *
     * @param array $bulkData An array of data representing the entities to create.
     * @param mixed $extraData Optional data to be passed to the entity creation process.
     * @return array|object|null An array of the created entities.
     * @psalm-param array $bulkData
     * @psalm-param array $extraData
     * @psalm-return array<object>|null
     */
    public function bulkCreate(array $bulkData, mixed $extraData = []): object|array|null
    {
        $entities = [];
        $userId = $extraData['userId'] ?? null;
        $currentTime = time();

        foreach ($bulkData as $item) {
            $entity = $item;
            $entity->setUuid(Uuid::uuid4()->toString());
            $entity->setCreatedAt($currentTime);
            $entity->setCreatedBy($userId);
            $entities[] = $entity;
            $this->getEntityManager()->persist($entity);
        }

        $this->getEntityManager()->flush();
        $this->getEntityManager()->clear();
        return $entities;
    }
}
