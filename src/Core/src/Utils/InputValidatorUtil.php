<?php

namespace Core\Utils;

class InputValidatorUtil
{
    public static function toMessage(array $inputValidatorValues)
    {
        $message = [];
        foreach ($inputValidatorValues as $key => $value) {
            $message[] = [
                'field' => $key,
                'errors' => $value,
                'current' => current($value)
            ];
        }
        return ($message);
    }
}
