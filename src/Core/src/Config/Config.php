<?php

namespace Core\Config;

class Config
{
    public const string POST_SUCCESS_MESSAGE = 'POST_SUCCESS_MESSAGE';
    public const string PATCH_SUCCESS_MESSAGE = 'PATCH_SUCCESS_MESSAGE';
    public const string VALIDATION_FAIL_MESSAGE = 'VALIDATION_FAIL_MESSAGE';
    public const string DELETE_SUCCESS_MESSAGE = 'DELETE_SUCCESS_MESSAGE';
    const string RESOURCE_PATH = '';

    protected string $entitySingle = '';
    protected string $entityPlural = '';
    protected string $entityClass = '';
    protected string $bodyBulkField = '';

    protected array $messages = [
        self::POST_SUCCESS_MESSAGE => 'registrado correctamente',
        self::PATCH_SUCCESS_MESSAGE => ' actualizado correctamente',
        self::VALIDATION_FAIL_MESSAGE => 'Datos inválidos',
        self::DELETE_SUCCESS_MESSAGE => 'eliminado correctamente',
    ];

    public function getEntitySingle(): string
    {
        return $this->entitySingle;
    }

    /**
     * @param string $entitySingle
     */
    public function setEntitySingle(string $entitySingle): void
    {
        $this->entitySingle = $entitySingle;
    }

    /**
     * @return string
     */
    public function getEntityPlural(): string
    {
        return $this->entityPlural;
    }

    /**
     * @param string $entityPlural
     */
    public function setEntityPlural(string $entityPlural): void
    {
        $this->entityPlural = $entityPlural;
    }

    /**
     * @return string
     */
    public function getEntityClass(): string
    {
        return $this->entityClass;
    }

    /**
     * @param string $entityClass
     */
    public function setEntityClass(string $entityClass): void
    {
        $this->entityClass = $entityClass;
    }

    /**
     * @return string
     */
    public function getBodyBulkField(): string
    {
        return $this->bodyBulkField;
    }

    /**
     * @param string $bodyBulkField
     */
    public function setBodyBulkField(string $bodyBulkField): void
    {
        $this->bodyBulkField = $bodyBulkField;
    }

    public function getMessages(): array
    {
        return $this->messages;
    }

    public function setMessages(array $messages): void
    {
        $this->messages = $messages;
    }

    public function getResourcePath(): string
    {
        return self::RESOURCE_PATH;
    }
}