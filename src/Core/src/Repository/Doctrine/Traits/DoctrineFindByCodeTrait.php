<?php

namespace Core\Repository\Doctrine\Traits;

trait DoctrineFindByCodeTrait
{
    public function doFindByCode(string $code): ?object
    {
        $qb = $this->getEntityManager()->createQueryBuilder();
        $tableName = $this->getClassMetadata()->getTableName();
        $qb->select($tableName)
            ->from($this->getEntityName(), $tableName)
            ->where($tableName . '.code = :code')
            ->andWhere($tableName . '.deletedAt IS NULL')
            ->setParameter('code', $code);

        return $qb->getQuery()->getOneOrNullResult();
    }
}
