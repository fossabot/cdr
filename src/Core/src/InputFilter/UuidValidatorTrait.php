<?php

declare(strict_types=1);

namespace Core\InputFilter;

use Laminas\Validator\NotEmpty;
use Laminas\Validator\StringLength;
use Laminas\Validator\Uuid;

trait UuidValidatorTrait
{
    public function addUuid($name, $allowEmpty = true, $familyName = ''): void
    {
        $finalName = (empty($familyName) === true) ? $name : $familyName;

        $this->add(
            [
                'name' => $name,
                'allow_empty' => $allowEmpty,
                'validators' => [
                    [
                        'name' => Uuid::class,
                        'options' => [
                            'messages' => [
                                Uuid::INVALID => $this->getMessageByField($name),
                                Uuid::NOT_STRING => $this->getMessageByField($name),
                            ],
                        ],
                    ],
                    [
                        'name' => StringLength::class,
                        'options' => [
                            'min' => 1,
                            'max' => 100,
                            'messages' => [
                                'stringLengthTooShort' => $this->getMessageByField($name),
                                'stringLengthTooLong' => $this->getMessageByField($name),
                            ],
                        ],
                    ],
                    [
                        'name' => NotEmpty::class,
                        'options' => [
                            'messages' => [
                                NotEmpty::INVALID => $this->getMessageByField($name),
                                NotEmpty::IS_EMPTY => $this->getMessageByField($name),
                            ],
                        ],
                    ]
                ],
                'filters' => [
                    ['name' => 'StripTags'],
                    ['name' => 'StringTrim'],
                ],
            ]
        );
    }
}
