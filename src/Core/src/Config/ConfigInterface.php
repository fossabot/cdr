<?php

namespace Core\Config;

interface ConfigInterface
{
    public function getEntitySingle(): string;

    public function setEntitySingle(string $entitySingle): void;

    public function getEntityPlural(): string;

    public function setEntityPlural(string $entityPlural): void;

    public function getEntityClass(): string;

    public function setEntityClass(string $entityClass): void;

    public function getBodyBulkField(): string;

    public function setBodyBulkField(string $bodyBulkField): void;

    public function getResourcePath(): string;
}
