<?php

namespace Core\InputFilter;

use Laminas\Validator\Callback;

trait Base64FileInputFilterTrait
{
    public function addBase64FileInput($name, $allowEmpty = true): void
    {


        $this->add([
            'name' => $name,
            'allow_empty' => $allowEmpty,
            'validators' => [
                [
                    'name' => 'Callback',
                    'options' => [
                        'callback' => function ($value) {
                            return $this->isValidBase64($value);
                        },
                        'messages' => [
                            Callback::INVALID_VALUE => $this->getMessageByField($name),
                        ]
                    ],
                ],
            ],
            'filters' => [
                ['name' => 'StringTrim'],
                ['name' => 'StripTags'],
            ],

        ]);
    }

    protected function isValidBase64($base64String): bool
    {
        if (preg_match('/^[a-zA-Z0-9\/\r\n+]*={0,2}$/', $base64String)) {
            $decodedData = base64_decode($base64String, true);
            if ($decodedData !== false) {
                return base64_encode($decodedData) === $base64String;
            }
        }
        return false;
    }
}
