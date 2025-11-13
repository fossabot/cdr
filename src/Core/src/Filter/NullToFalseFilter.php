<?php

namespace Core\Filter;

use Laminas\Filter\FilterInterface;

/**
 * Convert null value to FALSE
 */
class NullToFalseFilter implements FilterInterface
{
    public function filter($value)
    {
        return $value === null ? false : $value;
    }
}
