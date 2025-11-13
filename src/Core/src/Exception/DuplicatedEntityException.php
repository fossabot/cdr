<?php

declare(strict_types=1);

namespace Core\Exception;

use DomainException;
use Mezzio\ProblemDetails\Exception\CommonProblemDetailsExceptionTrait;
use Mezzio\ProblemDetails\Exception\ProblemDetailsExceptionInterface;

class DuplicatedEntityException extends DomainException implements ProblemDetailsExceptionInterface
{
    use CommonProblemDetailsExceptionTrait;

    /**
     * @return static
     */
    public static function create(string $message, array $additionalData = []): self
    {
//        $object = $additionalData['object'];
//        $data = $additionalData['data'];

        $e = new self($message);
        $e->status = 409;
        $e->detail = $message;
        $e->type = '/api/doc/resource-not-found';
        $e->title = 'Duplicate entry';
        $e->additional['parameters'] = $additionalData;
        return $e;
    }
}
