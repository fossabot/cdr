<?php

declare(strict_types=1);

namespace Core\Exception;

use DomainException;
use Mezzio\ProblemDetails\Exception\CommonProblemDetailsExceptionTrait;
use Mezzio\ProblemDetails\Exception\ProblemDetailsExceptionInterface;

class LockedException extends DomainException implements ProblemDetailsExceptionInterface
{
    use CommonProblemDetailsExceptionTrait;

    /**
     * @return static
     */
    public static function create(string $message): self
    {
        $e = new self($message);
        $e->status = 423;
        $e->detail = $message;
        $e->type = '';
        $e->title = 'Registro bloqueado';
        return $e;
    }
}
