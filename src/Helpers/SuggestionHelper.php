<?php

declare(strict_types=1);

namespace Clesson\Silverstripe\Autocomplete\Helpers;

use SilverStripe\ORM\DataObject;

/**
 * Finds suggestion strings in the records of a model.
 *
 * @package Clesson\Silverstripe\Autocomplete
 * @subpackage Helpers
 */
class SuggestionHelper
{
    /**
     * Returns the distinct values of a model property that contain the query.
     *
     * @param string $class DataObject class name
     * @param string $property Database field or computed property
     * @param string $query
     * @param int $limit
     * @return array<int, string>
     */
    public static function search_model(string $class, string $property, string $query, int $limit): array
    {
        if ($property === '' || !is_subclass_of($class, DataObject::class)) {
            return [];
        }

        if (DataObject::getSchema()->databaseField($class, $property) !== null) {
            return self::search_database_field($class, $property, $query, $limit);
        }

        return self::search_computed_property($class, $property, $query, $limit);
    }

    /**
     * Normalizes suggestion lists to unique non-empty strings.
     *
     * @param array<int|string, mixed> $items
     * @param int $limit
     * @return array<int, string>
     */
    public static function normalize(array $items, int $limit): array
    {
        $strings = array_map(static fn (mixed $item): string => trim((string) $item), $items);
        $strings = array_filter($strings, static fn (string $value): bool => $value !== '');

        return array_slice(array_values(array_unique($strings)), 0, $limit);
    }

    /**
     * Searches a database field. Values that start with the query come first.
     *
     * The query selects distinct values, so that many records with the same value
     * do not use up the limit.
     *
     * @param class-string<DataObject> $class
     * @param string $property
     * @param string $query
     * @param int $limit
     * @return array<int, string>
     */
    private static function search_database_field(string $class, string $property, string $query, int $limit): array
    {
        $values = [];

        foreach (['StartsWith', 'PartialMatch'] as $filter) {
            $records = $class::get()->filter($property . ':' . $filter, $query)->sort($property)->limit($limit);
            $values = self::normalize([...$values, ...$records->columnUnique($property)], $limit);

            if (count($values) >= $limit) {
                break;
            }
        }

        return $values;
    }

    /**
     * Searches a computed property. It has to read the records one by one until the limit is reached.
     *
     * @param class-string<DataObject> $class
     * @param string $property
     * @param string $query
     * @param int $limit
     * @return array<int, string>
     */
    private static function search_computed_property(string $class, string $property, string $query, int $limit): array
    {
        $matches = [];

        foreach ($class::get()->chunkedFetch() as $record) {
            $value = trim((string) $record->{$property});

            if (mb_stripos($value, $query) !== false) {
                $matches[$value] = $value;
            }

            if (count($matches) >= $limit) {
                break;
            }
        }

        return self::normalize($matches, $limit);
    }
}
