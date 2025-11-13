<?php

declare(strict_types=1);

namespace Core\InputFilter;

use Core\Filter\NullToEmptyStringFilter;
use Laminas\Validator\NotEmpty;
use Laminas\Validator\Regex;
use Laminas\Validator\StringLength;

trait StringValidatorTrait
{
    public function addString(
        string $name,
        bool   $allowEmpty = true,
        string $pattern = '',
        int    $min = 0,
        int    $max = 200
    ): void
    {
        $this->add(
            [
                'name' => $name,
                'allow_empty' => $allowEmpty,
                'validators' => [
                    [
                        'name' => Regex::class,
                        'options' => [
                            'pattern' => $pattern,
                            'messages' => [
                                Regex::INVALID => $this->getMessageByField($name),
                                Regex::NOT_MATCH => $this->getMessageByField($name),
                                Regex::ERROROUS => $this->getMessageByField($name),
                            ],
                        ],
                    ],
                    [
                        'name' => StringLength::class,
                        'options' => [
                            'min' => $min,
                            'max' => $max,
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
                    ['name' => NullToEmptyStringFilter::class],
                ],
            ]
        );
    }
}
