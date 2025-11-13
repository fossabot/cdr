<?php

namespace Core\InputFilter;

use Core\Filter\BaseBooleanToIntFilter;
use Laminas\Validator\InArray;

trait BooleanValidatorTrait
{
    public function addBoolean($name, $allowEmpty = true)
    {
        $this->add(
            [
                'name' => $name,
                'allow_empty' => $allowEmpty,
                'validators' => [
                    [
                        'name' => InArray::class,
                        'options' => [
                            'haystack' => [false, true],
                            'messages' => [
                                InArray::NOT_IN_ARRAY => $this->getMessageByField($name),
                            ],
                        ],
                    ],
                ],
                'filters' => [
                    ['name' => 'StringTrim'],
                    ['name' => 'Boolean'],
                    [
                        'name' => BaseBooleanToIntFilter::class,
                        'options' => [
                            'true' => 1,
                            'false' => 0
                        ]
                    ],
                ],
            ]
        );
    }
}
