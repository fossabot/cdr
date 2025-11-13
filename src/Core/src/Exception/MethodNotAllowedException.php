<?php

declare(strict_types=1);

namespace Core\Exception;

use Laminas\Mvc\Exception\DomainException;
use Mezzio\ProblemDetails\Exception\CommonProblemDetailsExceptionTrait;
use Mezzio\ProblemDetails\Exception\ProblemDetailsExceptionInterface;

class MethodNotAllowedException extends DomainException implements ProblemDetailsExceptionInterface
{
    use CommonProblemDetailsExceptionTrait;

    /**
     * @return static
     */
    public static function create(string $message): self
    {
        $e = new self($message);
        $e->status = 405;
        $e->detail = $message;
        $e->type = '/api/doc/method-not-allowed-error';
        $e->title = 'Método no permitido para este recurso';
        return $e;
    }
}
