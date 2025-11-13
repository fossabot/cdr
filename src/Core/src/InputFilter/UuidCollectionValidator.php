<?php

namespace Core\InputFilter;

use Laminas\Validator\AbstractValidator;
use Laminas\Validator\Uuid;

class UuidCollectionValidator extends AbstractValidator
{
    public const INVALID = 'invalid';

    protected $messageTemplates = [
        self::INVALID => "Valor invalido",
        //        self::TAG_NOT_ALLOWED => "Etiqueta inválida %value%",
    ];

    /**
     * @param array $value
     * @return bool
     */
    public function isValid($value): bool
    {
        if (empty($value)) {
            return false;
        }
        if (!$this->validateUuidItem($value)) {
            return false;
        }
        return true;
    }

    public function validateUuidItem($value): bool
    {
        $uuidValidator = new Uuid();
        foreach ($value as $item) {
            if (!$uuidValidator->isValid($item)) {
                $message = sprintf('Identificador no válido (%s)', $item);
                $this->setMessage($message, self::INVALID);
                $this->error(self::INVALID);
                return false;
            }
        }

        return true;
    }
}
