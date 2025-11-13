<?php

declare(strict_types=1);

namespace Core\InputFilter;

use Laminas\I18n\Validator\IsFloat;
use Laminas\Validator\Between;

trait PriceValidatorTrait
{
    public function addPrice($name, $allowEmpty = true, float $min = 0.00, float $max = 9999999999.9999): void
    {
        $this->add(
            [
                'name' => $name,
                'allow_empty' => $allowEmpty,
                'validators' => [
                    [
                        'name' => IsFloat::class,
                        'options' => [
                            'messages' => [
                                IsFloat::INVALID => $this->getMessageByField($name),
                                IsFloat::NOT_FLOAT => $this->getMessageByField($name),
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
                ],
            ]
        );
    }
}
