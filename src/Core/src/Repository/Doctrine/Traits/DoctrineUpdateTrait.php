<?php

namespace Core\Repository\Doctrine\Traits;

trait DoctrineUpdateTrait
{
    /**
     * @throws \Exception
     */
    public function doUpdate($old, $new, mixed $extraData = []): void
    {
        $fieldsNotUpdated = [
            'uuid',
            'id',
            'createdBy',
            'createdAt',
            'deletedBy',
            'deletedAt',
            'updatedAt',
            'updatedBy',
        ];

        $old = $this->updateNewValues($new, $old, $this->fieldsNotUpdated ?? $fieldsNotUpdated);
        $old->setUpdatedAt(time());
        $old->setUpdatedBy($extraData['userId'] ?? null);
        $this->save($old);
    }

    public function updateNewValues(mixed $new, mixed $old, mixed $fieldNotUpdated): mixed
    {
        $fieldNames = $this->getUpdateableFields();

        foreach ($fieldNames as $fieldName) {
            if (in_array($fieldName, $fieldNotUpdated)) {
                continue;
            }
            $capitalize = ucfirst($fieldName);
            $mtdSet = 'set' . $capitalize;
            $mtdGet = 'get' . $capitalize;
            if (!empty($new->$mtdGet()) || gettype($new->$mtdGet())) {
                $old->$mtdSet($new->$mtdGet());
            }
        }
        return $old;
    }

    private function getUpdateableFields(): array
    {
        return array_merge($this->_class->getFieldNames(), $this->_class->getAssociationNames());
    }
}
