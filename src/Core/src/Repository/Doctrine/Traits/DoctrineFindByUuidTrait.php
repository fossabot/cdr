<?php

namespace Core\Repository\Doctrine\Traits;

trait DoctrineFindByUuidTrait
{
    public function doFindByUuid(string $uuid): ?object
    {
        $qb = $this->getEntityManager()->createQueryBuilder();
        $tableName = $this->getClassMetadata()->getTableName();
        $qb->select($tableName)
            ->from($this->getEntityName(), $tableName)
            ->where($tableName . '.uuid = :uuid')
            ->andWhere($tableName . '.deletedAt IS NULL')
            ->setParameter('uuid', $uuid);
        $query = $qb->getQuery();
        // Configura el caché de resultados usando el uuid como key
        $cacheKey = sprintf('entity_uuid_%s', $uuid);
        // Habilita el caché de resultados con la nueva sintaxis
        $query->enableResultCache(600, $cacheKey); // 600 es el TTL en segundos
        // Ejecuta la consulta
        return $query->getOneOrNullResult();
    }
}
