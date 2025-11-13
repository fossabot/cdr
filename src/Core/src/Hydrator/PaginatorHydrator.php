<?php

namespace Core\Hydrator;

use Core\Repository\DbPaginator;
use Laminas\Hydrator\ReflectionHydrator;

class PaginatorHydrator extends ReflectionHydrator
{
    /**
     * @param DbPaginator $object
     * @return array|mixed[]
     */
    public function extract($object): array
    {
        return [];
    }


    /**
     * @param array $data
     * @param DbPaginator|object $object
     * @return DbPaginator
     */
    public function hydrate(array $data, object $object): DbPaginator
    {
        $limit = $data['limit'] ?? 10;
        $page = $data['page'] ?? 1;
        $offset = $limit * ($page - 1);

        $object->setOrder($this->prepareOrder($data['order']));
        $object->setFilter($this->prepareFilter($data['filter']));
        $object->setOffset($offset);
        $object->setLimit($limit);
        $object->setPage($page);

        return $object;
    }

    protected function prepareOrder($order): array
    {
        if (empty($order)) {
            return [];
        }
        $orderParts = explode(',', $order);
        return array_map(
            function ($orderItem) {
                $orderPart = explode(' ', trim($orderItem));
                return [
                    'sort' => $orderPart[0],
                    'order' => $orderPart[1] ?? 'ASC',
                ];
            },
            $orderParts
        );
    }

    public function prepareFilter($filter)
    {
        if (empty($filter)) {
            return [];
        }

        $data = json_decode($filter);
        return $data;
    }
}
