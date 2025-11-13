<?php

namespace Core\Repository\Doctrine\Traits;

use Core\Repository\DbPaginator;
use Doctrine\ORM\NonUniqueResultException;
use Doctrine\ORM\NoResultException;

trait DoctrineGetTotalRowsTrait
{
    /**
     * Gets the total number of rows for the query.
     *
     * @param DbPaginator $paginator Pagination information (unused in this method).
     * @return bool|float|int|string|null The total number of rows.
     * @throws NonUniqueResultException If multiple rows are found.
     * @throws NoResultException If no rows are found.
     * @psalm-param DbPaginator $paginator
     * @psalm-return bool|float|int|string|null
     */
    public function getTotalRows(DbPaginator $paginator): bool|float|int|string|null
    {
        $qb = $this->getEntityManager()->createQueryBuilder();

        $qb
            ->from($this->_entityName, $this->_class->getTableName())
            ->select('COUNT(' . $this->_class->getTableName() . '.uuid)')
            ->andWhere($this->_class->getTableName() . '.deletedAt IS NULL');
        $query = $qb->getQuery();
        return $query->getSingleScalarResult();
    }
}
