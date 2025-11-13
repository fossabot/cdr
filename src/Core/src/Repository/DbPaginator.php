<?php

namespace Core\Repository;

class DbPaginator
{
    public function __construct(
        protected array $columns = [],
        protected ?int  $page = 1,
        protected ?int  $limit = 10,
        protected ?int  $offset = 0,
        protected array $order = [],
        protected array $filter = [],
        protected       $user = '',
    )
    {
    }

    /**
     * @return array
     */
    public function getColumns(): array
    {
        return $this->columns;
    }

    /**
     * @param array $columns
     */
    public function setColumns(array $columns): void
    {
        $this->columns = $columns;
    }

    /**
     * @return int|null
     */
    public function getPage(): ?int
    {
        return $this->page;
    }

    /**
     * @param int|null $page
     */
    public function setPage(?int $page): void
    {
        $this->page = $page;
    }

    /**
     * @return int|null
     */
    public function getLimit(): ?int
    {
        return $this->limit;
    }

    /**
     * @param int|null $limit
     */
    public function setLimit(?int $limit): void
    {
        $this->limit = $limit;
    }

    /**
     * @return array
     */
    public function getOrder(): array
    {
        return $this->order;
    }

    /**
     * @param array $order
     */
    public function setOrder(array $order): void
    {
        $this->order = $order;
    }

    /**
     * @param array $filter
     */
    public function setFilter(array $filter): void
    {
        $this->filter = $filter;
    }

    /**
     * @return int|null
     */
    public function getOffset(): ?int
    {
        return $this->offset;
    }

    /**
     * @param int|null $offset
     */
    public function setOffset(?int $offset): void
    {
        $this->offset = $offset;
    }

    /**
     * @return string
     */
    public function getUser(): string
    {
        return $this->user;
    }

    /**
     * @param string $user
     */
    public function setUser(string $user): void
    {
        $this->user = $user;
    }

    public function prepareTextSearch(): string
    {
        $filters = $this->getFilter();

        $search = '';
        foreach ($filters as $filter) {
            $search .= $filter->value . ' ';

        }

        $words = explode(' ', trim($search));
        // If the string has one or two words, do nothing
        if (count($words) < 2) {
            return $search;
        }

        // If there are more than two words, insert '&' between the first two
        $result = $words[0] . ' & ' . $words[1];

        // If there are more words, append them after the first two
        if (count($words) > 2) {
            $result .= ' ' . implode(' ', array_slice($words, 2));
        }

        return $result;
    }

    /**
     * @return array
     */
    public function getFilter(): array
    {
        return $this->filter;
    }
}
