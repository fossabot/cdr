<?php

namespace Core\InputFilter;

use Core\Filter\NullToEmptyStringFilter;
use Laminas\Validator\Regex;
use Laminas\Validator\StringLength;

trait HtmlValidatorTrait
{
    public function addHtml($name, $allowEmpty = true, $pattern = '', $min = 0, $max = 0, $htmlTags = []): void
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
                        'name' => HtmlTagsValidator::class,
                        'options' => [
                            'tags' => $htmlTags,
                        ],
                    ],
                ],
                'filters' => [
                    //                ['name' => 'StripTags'],
                    ['name' => 'StringTrim'],

                    ['name' => NullToEmptyStringFilter::class],
                ],
            ]
        );
    }
}
