<?php

namespace Core\Repository\Doctrine\Traits;

trait DoctrineFindByUuidsTrait
{
    public function doFindByUuids(array $uuids): mixed
    {
        $qb = $this->getEntityManager()->createQueryBuilder();
        $tableName = $this->getClassMetadata()->getTableName();
        $qb->select($tableName)
            ->from($this->getEntityName(), $tableName)
//            ->where($tableName . '.uuid IN (:uuids)')
            ->where($tableName . '.uuid = any (ARRAY[:uuids])')
            ->andWhere($tableName . '.deletedAt IS NULL')
            ->setParameter('uuids', $uuids);
        return $qb->getQuery()->getArrayResult();
    }
}
