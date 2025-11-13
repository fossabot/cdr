<?php

declare(strict_types=1);

namespace Core\Exception;

use Core\Utils\InputValidatorUtil;
use DomainException;
use Mezzio\ProblemDetails\Exception\CommonProblemDetailsExceptionTrait;
use Mezzio\ProblemDetails\Exception\ProblemDetailsExceptionInterface;
use function current;

class UnprocessableEntityException extends DomainException implements ProblemDetailsExceptionInterface
{
    use CommonProblemDetailsExceptionTrait;

    /**
     * @param array $additionalData
     * @return static
     */
    public static function create(string $message, array $additionalData = []): self
    {
        $e = new self($message);
        $e->status = 422;
        $e->detail = $message;
        $e->type = '/api/doc/invalid-parameter';
        $e->title = 'Parámetro inválido';
        $e->additional['parameters'] = $additionalData;
        $e->additional['message'] = current(current($additionalData));
        $e->additional['message_detail'] = InputValidatorUtil::toMessage($additionalData);
        return $e;
    }
}
