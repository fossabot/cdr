<?php

declare(strict_types=1);

namespace Core\Exception;

use Laminas\Mvc\Exception\DomainException;
use Mezzio\ProblemDetails\Exception\CommonProblemDetailsExceptionTrait;
use Mezzio\ProblemDetails\Exception\ProblemDetailsExceptionInterface;

class ParametersInvalidException extends DomainException implements ProblemDetailsExceptionInterface
{
    use CommonProblemDetailsExceptionTrait;

    /**
     * @param array $additionalData
     * @return static
     */
    public static function create(string $message, array $additionalData = []): self
    {
        $e = new self($message);
        $e->status = 400;
        $e->detail = $message;
        $e->type = '/api/doc/invalid-parameter';
        $e->title = 'Mensaje de sistema';
        $e->additional['parameters'] = $additionalData;
        return $e;
    }
}
