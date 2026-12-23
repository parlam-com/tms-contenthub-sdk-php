<?php

declare(strict_types=1);

namespace Parlam\TMS\ContentHub\SDK\Internal;

/**
 * The single place where the request wire format is decided.
 *
 * - Property names are camelCase, as the API expects.
 * - `null` properties are omitted, never sent as `null`, so the server applies its own default.
 * - Enums travel as their numeric value (a backed enum encodes to its value): the API rejects member names.
 * - Dates travel as ISO 8601 with an explicit offset, normalised to UTC.
 *
 * @internal
 */
final class Json
{
    private function __construct()
    {
    }

    /**
     * Drops the `null` entries of a request object.
     *
     * @param array<string, mixed> $properties
     *
     * @return array<string, mixed>
     */
    public static function withoutNulls(array $properties): array
    {
        return array_filter($properties, static fn (mixed $value): bool => $value !== null);
    }

    /**
     * Writes a date as the API reads it: ISO 8601, UTC, explicit offset.
     */
    public static function date(\DateTimeInterface $date): string
    {
        return \DateTimeImmutable::createFromInterface($date)
            ->setTimezone(new \DateTimeZone('UTC'))
            ->format('Y-m-d\TH:i:sP');
    }

    /**
     * Encodes a request body.
     *
     * @throws \InvalidArgumentException the body cannot be encoded (e.g. a string that is not valid UTF-8)
     */
    public static function encode(mixed $body): string
    {
        try {
            return json_encode(
                $body,
                JSON_THROW_ON_ERROR | JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE | JSON_PRESERVE_ZERO_FRACTION,
            );
        } catch (\JsonException $e) {
            throw new \InvalidArgumentException('The request body cannot be encoded as JSON: ' . $e->getMessage(), 0, $e);
        }
    }
}
