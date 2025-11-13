<?php

declare(strict_types=1);

namespace Core\InputFilter;

use Laminas\InputFilter\InputFilter;

class BaseInputFilter extends InputFilter
{
    /**
     * Define el nombre en singular de la entidad
     */
    protected string $singular = '';

    /**
     * Define el nombre en plural de la entidad
     */
    protected string $plural = '';

    /**
     * Define la plantilla del mensaje a usarse para singluar
     */
    protected string $singularMessageTemplate = '';

    /**
     * Define la plantilla del mensaje a usarse para plural
     */
    protected string $pluralMessageTemplate = '';

    protected array $messages = [];

    public function getMessageByField($name)
    {
        if (isset($this->messages[$name])) {
            return $this->messages[$name];
        }
        return sprintf($this->singularMessageTemplate, $name);
    }


    public function parseErrors(): string
    {
        $data = $this->getMessages();
        $errors = [];
        foreach ($data['parameters'] as $param => $messages) {
            foreach ($messages as $type => $message) {
                $errors[] = $param . ': ' . $message;
            }
        }
        return implode("\n", $errors);
    }
}
