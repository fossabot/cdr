<?php

namespace Core\InputFilter;

use Laminas\Validator\Callback;

trait ArrayValidationTrait
{
    public function addArray($name, $allowEmpty = true): void
    {
        $this->add([
            'name' => $name,
            'required' => !$allowEmpty,
            'validators' => [
                [
                    'name' => 'Callback',
                    'options' => [
                        'messages' => [
                            Callback::INVALID_VALUE => $this->getMessageByField($name),
                        ],
                        'callback' => function ($value) {
                            if (!empty($value)) {
                                return is_array($value);
                            } else {
                                return true;
                            }

                        },
                    ],
                ],

            ],
        ]);
    }
}
