<?php

namespace Core\Repository\Doctrine\Traits;

use Exception;

/**
 * Trait for saving entities using Doctrine.
 */
trait DoctrineSaveTrait
{
    /**
     * Saves an object to the database.
     *
     * @param object $object The object to be saved.
     * @throws Exception If there is an error saving the object.
     * @psalm-param object $object
     * @psalm-return object
     */
    public function save(object $object): object
    {
        // Get the cache service from the Entity Manager configuration
        $cache = $this->getEntityManager()->getConfiguration()->getResultCacheImpl();

        if ($cache) {
            // Build the cache key based on the UUID of the object
            $uuid = $object->getUuid(); // Assuming the object has a getUuid method
            $cacheKey = sprintf('entity_uuid_%s', $uuid);

            // Delete the cache entry associated with the UUID
            $cache->delete($cacheKey);
        }

        // Persist and save the object
        $this->getEntityManager()->persist($object);
        $this->getEntityManager()->flush();

        return $object;
    }


}
