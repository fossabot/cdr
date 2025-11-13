<?php

namespace Core\Repository\Doctrine\Traits;

trait DoctrineFindByIdTrait
{
    public function doFindById(int $id): ?object
    {
        $qb = $this->getEntityManager()->createQueryBuilder();
        $tableName = $this->getClassMetadata()->getTableName();
        $qb->select($tableName)
            ->from($this->getEntityName(), $tableName)
            ->where($tableName . '.id = :id')
            ->andWhere($tableName . '.deletedAt IS NULL')
            ->setParameter('id', $id);

        return $qb->getQuery()->getOneOrNullResult();
    }
}
