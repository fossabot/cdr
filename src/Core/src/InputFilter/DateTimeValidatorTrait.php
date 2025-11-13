<?php

namespace Core\InputFilter;

use Laminas\Validator\Date;

trait DateTimeValidatorTrait
{
    public function addDate($name, $allowEmpty = true, $pattern = 'Y-m-d')
    {
        $this->add(
            [
                'name' => $name,
                'allow_empty' => $allowEmpty,
                'validators' => [
                    [
                        'name' => Date::class,
                        'options' => [
                            'format' => $pattern,
                            'messages' => [
                                Date::FALSEFORMAT => $this->getMessageByField($name),
                                Date::INVALID => $this->getMessageByField($name),
                                Date::INVALID_DATE => $this->getMessageByField($name),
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
