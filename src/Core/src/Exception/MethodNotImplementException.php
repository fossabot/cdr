<?php

declare(strict_types=1);

namespace Core\Exception;

use Exception;

class MethodNotImplementException extends Exception
{
    /** @var string */
    protected $message = 'Method not implement';

    /** @var int */
    protected $code = 500;
}
