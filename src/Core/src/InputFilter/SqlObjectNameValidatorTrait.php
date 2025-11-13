<?php

declare(strict_types=1);

namespace Core\InputFilter;

use Laminas\Validator\Regex;
use Laminas\Validator\StringLength;

trait SqlObjectNameValidatorTrait
{
    protected string $sqlObjectNameRegexp = '/^[0-9a-zA-Zá-úÁ-Úä-ÜñÑ\_,.\- ]*$/';

    public function addSqlObject($name)
    {
        $this->add(
            [
                'name' => $name,
                'allow_empty' => true,
                'validators' => [
                    [
                        'name' => Regex::class,
                        'options' => [
                            'pattern' => $this->sqlObjectNameRegexp,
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
                            'min' => 1,
                            'max' => 250,
                            'messages' => [
                                'stringLengthTooShort' => $this->getMessageByField($name),
                                'stringLengthTooLong' => $this->getMessageByField($name),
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
