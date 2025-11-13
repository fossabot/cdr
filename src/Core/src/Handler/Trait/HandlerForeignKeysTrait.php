<?php

namespace Core\Handler\Trait;

use Core\Utils\ArrayUtils;
use Exception;

trait HandlerForeignKeysTrait
{
    /**
     * Resolves foreign keys in the provided values.
     *
     * @param array $values The values for which foreign keys will be resolved.
     * @return array The values with resolved foreign keys.
     */
    public function resolveForeignKeys(array $values): array
    {
        $fks = $this->config->getFkMap();

        foreach ($fks as $fk) {
            $uuid = $values[$fk['payload_uuid']];
            $values[$fk['to']] = $this->{$fk['service']}->findByUuid($uuid);
        }
        return $values;
    }

    /**
     * Prepares bulk data for processing, handling potential foreign key lookups.
     *
     * This function takes an array of bulk data (`$payload`) and processes it based on the configuration
     * provided by `$this->config`. It checks for the presence of a 'fkMap' within the configuration,
     * which defines foreign key relationships. If the 'fkMap' exists, it performs lookups for foreign key
     * references within the data and replaces them with the actual referenced objects.
     *
     * @param array $payload The array of data to be prepared.
     * @return array The processed bulk data with resolved foreign key references (if applicable).
     *
     * @throws Exception If the 'getBodyBulkField' method on the configuration object throws an exception.
     */
    public function bulkPrepare(array $payload): array
    {
        $bulkField = $this->config->getBodyBulkField();
        $bulkPayload = $payload[$bulkField];
        $fks = $this->config->getFkMap();

        // Combine lookups for efficiency
        $fkMap = ArrayUtils::transformDataToMap($fks, 'payload_uuid', function ($item) {
            return [$item['service'], $item['to']];
        });

        foreach ($bulkPayload as $key => $itemPayload) {
            // Process only relevant fields
            $fieldsToProcess = array_filter(array_keys($itemPayload), function ($field) use ($fkMap) {
                return isset($fkMap[$field]);
            });

            foreach ($fieldsToProcess as $field) {
                [$fkService, $fkTo] = $fkMap[$field];
                $fieldUuid = $itemPayload[$field];
                $fkElement = $this->$fkService->findByUuid($fieldUuid);
                $itemPayload[$fkTo] = $fkElement;
            }

            $bulkPayload[$key] = $itemPayload;
        }

        return $bulkPayload;
    }

    /**
     * Checks if a string ends with "_uuid".
     *
     * This function determines whether the provided `$field` string ends with the "_uuid" suffix.
     * This is typically used to identify fields in data that represent UUID values.
     *
     * @param string $field The string to be checked.
     * @return bool True if the string ends with "_uuid", false otherwise.
     */
    public function isUuidField($field): bool
    {
        return str_ends_with($field, '_uuid');
    }
}
