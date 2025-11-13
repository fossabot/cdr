<?php

declare(strict_types=1);

namespace Core\InputFilter;

use Core\Exception\ParametersInvalidException;
use Exception;
use Laminas\Validator\AbstractValidator;
use Laminas\Validator\Uuid;

trait CommonValidatorTrait
{
    /**
     * @throws Exception
     */
    public function validateUuid($uuid): AbstractValidator
    {
        $validator = new Uuid(
            [
                'messages' => [
                    Uuid::INVALID => 'Identificador inválido',
                ],
            ]
        );

        if (!$validator->isValid($uuid)) {
            throw ParametersInvalidException::create('Identificador inválido');

            //            throw ParametersInvalidException::create(sprintf(
            //                'Method %s is not implemented for the requested resource',
            //                strtoupper($uuid)
            //            ), $validator->getMessages());

            //            throw new ValidatorException(current($validator->getMessages()), Response::STATUS_CODE_422);
        }
        return $validator;
    }
}
