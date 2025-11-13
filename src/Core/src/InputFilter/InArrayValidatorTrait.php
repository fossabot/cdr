<?php

declare(strict_types=1);

namespace Core\InputFilter;

use Laminas\Validator\InArray;

trait InArrayValidatorTrait
{
    public function addInArray($name, $allowEmpty = true, $hayStack = [], $messages = [])
    {
        $this->add(
            [
                'name' => $name,
                'allow_empty' => $allowEmpty,
                'validators' => [
                    [
                        'name' => InArray::class,
                        'options' => [
                            'haystack' => $hayStack,
                            'messages' => [
                                InArray::NOT_IN_ARRAY => $this->getMessageByField($name),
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
