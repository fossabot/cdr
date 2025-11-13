<?php

namespace Core\Utils;

use TypeError;

class ArrayUtils
{
    /**
     * Filters an array of objects by UUID.
     *
     * This method iterates over the provided array of objects and returns the first
     * object that has the specified UUID. If no match is found, it returns null.
     *
     * @param array $haystack The array of objects to filter.
     * @param string $uuid The UUID to search for.
     *
     * @return mixed|null The first object that matches the UUID, or null if no match is found.
     */
    public static function filterByUuid(array $haystack, string $uuid): mixed
    {
        foreach ($haystack as $item) {
            if ($item->getUuid() === $uuid) {
                return $item;
            }
        }
        return null;
    }

    /**
     * Filters an array of associative arrays by a specific key-value pair.
     *
     * This method iterates over the provided array and returns the first element
     * that matches the given key-value pair. If no match is found, it returns null.
     *
     * @param array $haystack The array to filter.
     * @param string $key The key to search for.
     * @param mixed $value The value to match against.
     *
     * @return array|null The first element that matches the key-value pair, or null if no match is found.
     */
    public static function filterByKeyValue(array $haystack, string $key, mixed $value): mixed
    {
        foreach ($haystack as $item) {
            if ($item[$key] === $value) {
                return $item;
            }
        }
        return null;
    }

    public static function filterByKey(array $haystack, string $key): mixed
    {
        foreach ($haystack as $item) {
            if ($item[$key] === $key) {
                return $item;
            }
        }
        return null;
    }

    /**
     * Transforms an array of data into a map using a specified key field.
     *
     * This function takes an array of data, a key field name, and an optional value callback function.
     * It iterates through the data and creates a new associative array (map) where the keys are extracted
     * from the specified key field of each item, and the values are either the entire item (if no callback
     * is provided) or the result of calling the callback function with the item as an argument.
     *
     * @param array $data The data array to be transformed.
     * @param string $keyField The name of the field to be used as the key in the map.
     * @param callable|null $valueCallback (optional) A callback function that receives an item from the data array
     *                      and returns the corresponding value for the map.
     *                      If not provided, the entire item will be used as the value.
     * @return array The transformed map containing key-value pairs.
     *
     * @throws TypeError If the provided $keyField is not a string.
     */
    public static function transformDataToMap(array $data, string $keyField, callable $valueCallback = null): array
    {
        $transformedMap = [];
        foreach ($data as $item) {
            if (!is_string($keyField)) {
                throw new TypeError('Key field must be a string.');
            }
            $key = $item[$keyField];
            $value = $valueCallback ? $valueCallback($item) : $item;
            $transformedMap[$key] = $value;
        }
        return $transformedMap;
    }

    /**
     * Merges multiple arrays recursively, giving precedence to later arrays.
     *
     * @param array $arrays The arrays to merge.
     * @return array The merged array.
     */
    public static function mergeRecursive(array ...$arrays): array
    {
        $merged = [];

        foreach ($arrays as $array) {
            foreach ($array as $key => $value) {
                if (is_array($value) && isset($merged[$key]) && is_array($merged[$key])) {
                    $merged[$key] = static::mergeRecursive($merged[$key], $value);
                } else {
                    $merged[$key] = $value;
                }
            }
        }

        return $merged;
    }

    /**
     * Removes an element from an array by value, preserving the original array keys.
     *
     * @param array $array The array to remove the element from.
     * @param mixed $value The element to remove.
     * @return array The modified array with the element removed.
     */
    public static function removeByValue(array $array, $value): array
    {
        return array_values(array_diff($array, [$value]));
    }

    /**
     * Checks if an array contains a specific value.
     *
     * @param array $array The array to check.
     * @param mixed $value The value to search for.
     * @param bool $strict Whether to use strict comparison or not.
     * @return bool True if the array contains the value, false otherwise.
     */
    public static function contains(array $array, $value, bool $strict = false): bool
    {
        return in_array($value, $array, $strict);
    }
}
