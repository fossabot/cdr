<?php

declare(strict_types=1);

namespace Core\InputFilter;

use Laminas\I18n\Validator\IsInt;
use Laminas\Validator\Between;

trait IntegerValidatorTrait
{
    public function addInteger($name, $allowEmpty = true, $min = 0, $max = 999999999)
    {
        $this->add(
            [
                'name' => $name,
                'allow_empty' => $allowEmpty,
                'validators' => [
                    [
                        'name' => IsInt::class,
                        'options' => [
                            'messages' => [
                                IsInt::INVALID => $this->getMessageByField($name),
                                IsInt::NOT_INT => $this->getMessageByField($name),
                                IsInt::NOT_INT_STRICT => $this->getMessageByField($name),
                            ],
                        ],
                    ],
                    [
                        'name' => Between::class,
                        'options' => [
                            'min' => $min,
                            'max' => $max,
                            'inclusive' => true,
                            'messages' => [
                                Between::NOT_BETWEEN => $this->getMessageByField($name),
                                Between::NOT_BETWEEN_STRICT => $this->getMessageByField($name),
                                Between::VALUE_NOT_NUMERIC => $this->getMessageByField($name),
                                Between::VALUE_NOT_STRING => $this->getMessageByField($name),
                            ],
                        ],
                    ],
                ],
                'filters' => [
                    ['name' => 'StripTags'],
                    ['name' => 'StringTrim'],
                    ['name' => 'ToInt'],
                ],
            ]
        );
    }
}
