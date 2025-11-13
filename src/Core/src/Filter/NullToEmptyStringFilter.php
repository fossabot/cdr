<?php

namespace Core\Filter;

use Laminas\Filter\FilterInterface;

/**
 * Convert null to empty string ('')
 */
class NullToEmptyStringFilter implements FilterInterface
{
    public function filter($value)
    {
        return $value === null ? '' : $value;
    }
}
