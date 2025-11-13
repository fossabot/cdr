<?php

declare(strict_types=1);

namespace Core\InputFilter;

use Laminas\Validator\Uri;

trait UrlValidatorTrait
{
    public function addUrl($name, $allowEmpty = true)
    {
        $this->add(
            [
                'name' => $name,
                'allow_empty' => $allowEmpty,
                'validators' => [
                    [
                        'name' => Uri::class,
                        'options' => [
                            'messages' => [
                                Uri::INVALID => $this->getMessageByField($name),
                                Uri::NOT_URI => $this->getMessageByField($name),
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
