<?php

namespace Core\InputFilter;

use Laminas\Validator\AbstractValidator;

class RucValidator extends AbstractValidator
{
    public const INVALID_START_CHARS = 'invalid_start_chars';
    public const INVALID_LENGTH = 'invalid_length';
    public const INVALID = 'invalid';

    protected $messageTemplates = [
        self::INVALID_START_CHARS => "El número RUC('%value%') debe de comenzar con 10,20,15 o 17",
        self::INVALID_LENGTH => "El número RUC('%value%') debe de tener solo 11 dígitos",
        self::INVALID => "El número RUC('%value%') debe de tener solo dígitos",
    ];

    public function isValid($value)
    {
        $this->setValue($value);

        $startChars = substr($value, 0, 2);

        if ($this->isNumeric($value) || $this->haveValidStartChar($startChars) || $this->isValidLen($value)) {
            return false;
        }

        return true;
    }

    private function isNumeric($value)
    {
        if (!is_numeric($value)) {
            $this->error(self::INVALID);
            return false;
        }
        return true;
    }

    private function haveValidStartChar($startChars)
    {
        if (!in_array($startChars, ['10', '20', '15', '17'])) {
            $this->error(self::INVALID_START_CHARS);
            return false;
        }
        return true;
    }

    private function isValidLen($value)
    {
        if (strlen($value) !== 11) {
            $this->error(self::INVALID_LENGTH);
            return false;
        }
        return true;
    }
}
