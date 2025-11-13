<?php

namespace Core\InputFilter;

use Laminas\Validator\AbstractValidator;

class JsonValidator extends AbstractValidator
{
    public const INVALID = 'invalid';

    protected $messageTemplates = [
        self::INVALID => "El Json es invalido",
    ];

    public function isValid($value)
    {
        $this->setValue($value);

        if (json_decode($value) === null) {
            return false;
        }
        return true;
    }
}
