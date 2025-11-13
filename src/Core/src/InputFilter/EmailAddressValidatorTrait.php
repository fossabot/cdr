<?php

namespace Core\InputFilter;

use Laminas\Validator\EmailAddress;

trait EmailAddressValidatorTrait
{
    public function addEmailAddress($name, $allowEmpty = true, $options = [])
    {
        $validators = [
            [
                'name' => EmailAddress::class,
                'options' => [
                    'messages' => [
                        EmailAddress::INVALID => $this->getMessageByField($name),
                        EmailAddress::DOT_ATOM => $this->getMessageByField($name),
                        EmailAddress::INVALID_FORMAT => $this->getMessageByField($name),
                        EmailAddress::INVALID_HOSTNAME => $this->getMessageByField($name),
                        EmailAddress::INVALID_LOCAL_PART => $this->getMessageByField($name),
                        EmailAddress::INVALID_MX_RECORD => $this->getMessageByField($name),
                        EmailAddress::LENGTH_EXCEEDED => $this->getMessageByField($name),
                        EmailAddress::INVALID_SEGMENT => $this->getMessageByField($name),
                        EmailAddress::QUOTED_STRING => $this->getMessageByField($name),
                    ],
                ],
            ],
        ];

        $this->add(
            [
                'name' => $name,
                'allow_empty' => $allowEmpty,
                'validators' => $validators,
                'filters' => [
                    ['name' => 'StripTags'],
                    ['name' => 'StringTrim'],
                ],
            ]
        );
    }
}
