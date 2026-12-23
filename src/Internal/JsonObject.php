<?php

declare(strict_types=1);

namespace Parlam\TMS\ContentHub\SDK\Internal;

/**
 * A read-only view over one decoded JSON object, used to map response bodies onto the models.
 *
 * Property lookup is case-insensitive (exact match first), like the .NET SDK's deserializer: the API
 * writes camelCase, but a body that has been through a gateway or a fixture is not worth losing over case.
 * A missing property, or an explicit `null`, yields the property's default; a property of the wrong JSON
 * type is a response this SDK cannot read and throws {@see \UnexpectedValueException}, which the transport
 * turns into a {@see \Parlam\TMS\ContentHub\SDK\ParlamTmsContentHubApiException}.
 *
 * @internal
 */
final class JsonObject
{
    /**
     * @param array<array-key, mixed> $data
     */
    private function __construct(private readonly array $data)
    {
    }

    /**
     * Wraps a decoded JSON value that must be an object.
     *
     * @throws \UnexpectedValueException the value is not a JSON object
     */
    public static function from(mixed $value, string $what = 'response'): self
    {
        if (!is_array($value) || (array_is_list($value) && $value !== [])) {
            throw new \UnexpectedValueException(sprintf('Expected a JSON object for %s.', $what));
        }

        return new self($value);
    }

    /**
     * Maps a decoded JSON value that must be an array of objects.
     *
     * @template T
     *
     * @param callable(self): T $map
     *
     * @return list<T>
     *
     * @throws \UnexpectedValueException the value is not a JSON array of objects
     */
    public static function mapList(mixed $value, callable $map, string $what = 'response'): array
    {
        if (!is_array($value) || !array_is_list($value)) {
            throw new \UnexpectedValueException(sprintf('Expected a JSON array for %s.', $what));
        }

        $result = [];
        foreach ($value as $item) {
            $result[] = $map(self::from($item, $what . ' item'));
        }

        return $result;
    }

    public function has(string $name): bool
    {
        return $this->raw($name) !== null;
    }

    public function string(string $name, string $default = ''): string
    {
        return $this->nullableString($name) ?? $default;
    }

    public function nullableString(string $name): ?string
    {
        $value = $this->raw($name);
        if ($value === null || is_string($value)) {
            return $value;
        }

        throw $this->wrongType($name, 'a string');
    }

    public function int(string $name, int $default = 0): int
    {
        return $this->nullableInt($name) ?? $default;
    }

    public function nullableInt(string $name): ?int
    {
        $value = $this->raw($name);
        if ($value === null || is_int($value)) {
            return $value;
        }

        // A whole number written with a fraction ("5.0") is still the number the field holds.
        if (is_float($value) && floor($value) === $value && abs($value) <= PHP_INT_MAX) {
            return (int) $value;
        }

        throw $this->wrongType($name, 'an integer');
    }

    public function bool(string $name, bool $default = false): bool
    {
        $value = $this->raw($name);
        if ($value === null) {
            return $default;
        }
        if (is_bool($value)) {
            return $value;
        }

        throw $this->wrongType($name, 'a boolean');
    }

    /**
     * @throws \UnexpectedValueException the value is present but not an ISO 8601 date
     */
    public function dateTime(string $name): \DateTimeImmutable
    {
        return $this->nullableDateTime($name) ?? new \DateTimeImmutable('@0');
    }

    public function nullableDateTime(string $name): ?\DateTimeImmutable
    {
        $value = $this->nullableString($name);
        if ($value === null) {
            return null;
        }

        try {
            // A value without an offset is read as UTC: every date this API returns is a UTC instant.
            return new \DateTimeImmutable($value, new \DateTimeZone('UTC'));
        } catch (\Exception $e) {
            throw new \UnexpectedValueException(
                sprintf("Property '%s' is not a date: '%s'.", $name, $value),
                0,
                $e,
            );
        }
    }

    /**
     * @template T
     *
     * @param callable(self): T $map
     *
     * @return list<T>
     */
    public function list(string $name, callable $map): array
    {
        return $this->nullableList($name, $map) ?? [];
    }

    /**
     * @template T
     *
     * @param callable(self): T $map
     *
     * @return list<T>|null
     */
    public function nullableList(string $name, callable $map): ?array
    {
        $value = $this->raw($name);
        if ($value === null) {
            return null;
        }

        return self::mapList($value, $map, sprintf("property '%s'", $name));
    }

    /**
     * A list of integers; missing or null is an empty list.
     *
     * @return list<int>
     *
     * @throws \UnexpectedValueException the value is not an array of integers
     */
    public function intList(string $name): array
    {
        $value = $this->raw($name);
        if ($value === null) {
            return [];
        }
        if (!is_array($value)) {
            throw $this->wrongType($name, 'an array of integers');
        }

        $result = [];
        foreach ($value as $item) {
            if (is_int($item)) {
                $result[] = $item;
            } elseif (is_float($item) && floor($item) === $item && abs($item) <= PHP_INT_MAX) {
                $result[] = (int) $item;
            } else {
                throw new \UnexpectedValueException(sprintf(
                    "Property '%s' holds %s, expected integers.",
                    $name,
                    get_debug_type($item),
                ));
            }
        }

        return $result;
    }

    private function raw(string $name): mixed
    {
        if (array_key_exists($name, $this->data)) {
            return $this->data[$name];
        }

        foreach ($this->data as $key => $value) {
            if (strcasecmp((string) $key, $name) === 0) {
                return $value;
            }
        }

        return null;
    }

    private function wrongType(string $name, string $expected): \UnexpectedValueException
    {
        return new \UnexpectedValueException(sprintf(
            "Property '%s' is %s, expected %s.",
            $name,
            get_debug_type($this->raw($name)),
            $expected,
        ));
    }
}
