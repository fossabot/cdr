<?php

namespace Core\Repository\Doctrine;

use Doctrine\ORM\QueryBuilder;

/**
 * Class for utility functions used with Doctrine QueryBuilder.
 */
class DbUtils
{
    /**
     * Prepares order by clauses for a query builder based on provided order data.
     *
     * @param array<array<string, string>> $order An array of order definitions.
     *          Each definition should have keys 'sort' (field to sort by) and 'order' (ASC or DESC).
     * @param QueryBuilder $queryBuilder The query builder to modify.
     * @return QueryBuilder The modified query builder with order by clauses added.
     * @psalm-param array<array{sort: string, order: string}> $order
     * @psalm-return QueryBuilder
     */
    public static function prepareOrder(array $order, QueryBuilder $queryBuilder): QueryBuilder
    {
        foreach ($order as $orderValue) {
            $queryBuilder->addOrderBy(sort: $orderValue['sort'], order: $orderValue['order']);
        }
        return $queryBuilder;
    }


    /**
     * Prepares filter conditions for a query builder based on provided filter data.
     *
     * @param string $table The table name to be used for removing table prefixes from filter keys.
     * @param array<object> $filter An array of filter definitions.
     *          Each definition should have keys 'key' (field to filter by) and 'value' (the filter value).
     * @param QueryBuilder $queryBuilder The query builder to modify.
     * @return QueryBuilder The modified query builder with filter conditions added.
     * @psalm-param array<object{key: string, value: mixed}> $filter
     * @psalm-return QueryBuilder
     */
    public static function prepareFilter($table, array $filter, QueryBuilder $queryBuilder): QueryBuilder
    {
        $predicate = '';

        foreach ($filter as $filterItem) {
            $field = self::removeTable($table, $filterItem->key);
            if (is_array($filterItem->value)) {
                $predicate = sprintf('%s IN (:%s)', $filterItem->key, $field);
                $queryBuilder->andWhere($predicate)
                    ->setParameter($field, $filterItem->value);
                continue;
            }

            if (!is_array($filterItem->value)) {
                if (is_null($filterItem->value)) {
                    $queryBuilder->andWhere(sprintf('%s IS NULL', $filterItem->key));
                    continue;
                }


                switch ($field) {
                    case 'name':
                        $predicate = $queryBuilder->expr()->like($filterItem->key, ':' . $field);
                        //sprintf('%s ILIKE (:%s)', $filterItem->key, $field);
                        //
                        $queryBuilder->andWhere($predicate)
                            ->setParameter($field, '%' . $filterItem->value . '%');
                        break;
                    default:
                        $predicate = sprintf('%s = (:%s)', $filterItem->key, $field);
                        $queryBuilder->andWhere($predicate)
                            ->setParameter($field, $filterItem->value);
                }


            }
        }

        return $queryBuilder;
    }

    /**
     * Removes the table prefix from a field name.
     *
     * @param string $table The table name to remove.
     * @param string $value The field name with potential table prefix.
     * @return string The field name without the table prefix.
     * @psalm-param string $table non-empty
     * @psalm-param string $value
     * @psalm-return string
     */
    private static function removeTable(string $table, string $value): string
    {
        return str_replace($table . '.', '', $value);
    }

    /**
     * @param $tableName
     * @param $tableReplace
     * @param array $filters
     * @return array
     */
    public static function cleanFilter($tableName, $tableReplace, array $filters): array
    {

        $retry = [];
        foreach ($filters as $filter) {
            $key = str_replace($tableName, $tableReplace, $filter->key);
            if (substr_count($key, '.') === 1) {
                $filter->key = $key;
                $retry[] = $filter;
            }
        }
        return $retry;
    }
}
