<?php

namespace Core\InputFilter;

trait JsonValidatorTrait
{
    public function addJson($name, $allowEmpty = true)
    {
        $this->add(
            [
                'name' => $name,
                'allow_empty' => $allowEmpty,
                'validators' => [
                    [
                        'name' => JsonValidator::class,
                        'options' => [
                            'messages' => [
                                JsonValidator::INVALID => $this->getMessageByField($name),
                            ],
                        ],
                    ],
                ],
                'filters' => [
                    ['name' => 'StripTags'],
                    ['name' => 'StringTrim'],
                ],
            ]
        );
    }
}
