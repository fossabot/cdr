<?php

namespace Core\Filter;

use Laminas\Filter\FilterInterface;

class BaseBooleanToIntFilter implements FilterInterface
{
    protected $default;

    /**
     * @param $default
     */
    public function __construct($default)
    {
        $this->default = $default;
    }


    public function filter($value)
    {
        if ($value === true) {
            return $this->default['true'];
        }
        return $this->default['false'];
    }
}
