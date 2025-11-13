<?php

namespace Core\Repository\Doctrine\Traits;

use Core\Repository\DbPaginator;
use Core\Repository\Doctrine\DbUtils;

trait DoctrineGetAllTrait
{
    /**
     * Gets the list of results for the query.
     *
     * Alias for execute(null, $hydrationMode = HYDRATE_OBJECT).
     *
     * @param DbPaginator $paginator
     * @return mixed
     */
    public function fetchAll(DbPaginator $paginator): array
    {
        $qb = $this->getEntityManager()->createQueryBuilder();
        $tableName = $this->getClassMetadata()->getTableName();
        $qb->select($tableName)
            ->from($this->getEntityName(), $tableName)
            ->andWhere($tableName . '.deletedAt IS NULL')
            ->setFirstResult($paginator->getOffset())
            ->setMaxResults($paginator->getLimit());

        $qb = DbUtils::prepareOrder($paginator->getOrder(), $qb);
        $qb = DbUtils::prepareFilter($tableName, $paginator->getFilter(), $qb);
        $query = $qb->getQuery();
        return $query->getResult();
    }
}
