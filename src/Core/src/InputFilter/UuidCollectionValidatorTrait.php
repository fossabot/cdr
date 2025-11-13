<?php

namespace Core\InputFilter;

trait UuidCollectionValidatorTrait
{
    public function addUuidCollection($name, $allowEmpty = true)
    {
        $this->add(
            [
                'name' => $name,
                'allow_empty' => $allowEmpty,
                'validators' => [
                    [
                        'name' => UuidCollectionValidator::class,
                        'options' => [
                            'messages' => [
                                UuidCollectionValidator::INVALID => $this->getMessageByField($name),
                            ],
                        ],
                    ],
                    //                [
                    //                    'name' => NotEmpty::class,
                    //                    'options' => [
                    //                        'messages' => [
                    //                            NotEmpty::INVALID => $this->getMessageByField($name),
                    //                            NotEmpty::IS_EMPTY => $this->getMessageByField($name),
                    //                        ],
                    //                    ],
                    //                ]
                ],
                //            'filters' => [
                //                ['name' => 'StripTags'],
                //                ['name' => 'StringTrim'],
                //            ],
            ]
        );
    }
}
