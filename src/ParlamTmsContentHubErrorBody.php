<?php

declare(strict_types=1);

namespace Parlam\TMS\ContentHub\SDK;

/**
 * Reads the two error documents a caller of this SDK can receive, and gives up quietly on anything else.
 *
 * **Two shapes, because there are two answering parties on one hop.** The Content Hub's `REST_API`
 * connector refuses a handful of things by itself as `{ "error": { "code", "message" } }`; everything it
 * relays comes back in Parlam's own shape, `{ "internalCode", "message", "title", "messageDetails" }`.
 *
 * **Failing to parse is normal and must not throw.** A 502 from a load balancer is HTML, a 413 has no body
 * at all, and a proxy in a customer's own network can return anything it likes. The caller still needs the
 * status and the raw body, which is why every failure here yields "no code, no message".
 */
final class ParlamTmsContentHubErrorBody
{
    /** A translatable validation key, which Parlam uses as the code of the refusal it words. */
    private const BACKEND_ERROR_KEY = '/^backend-error\.[a-z0-9]+(?:[.-][a-z0-9]+)*$/';

    /**
     * @param string|null  $code    the machine-readable code, when the body carried one
     * @param string|null  $message the body's own sentence, when it carried one
     * @param list<string> $details the `key=value` specifics Parlam attaches to a rejection
     */
    private function __construct(
        public readonly ?string $code,
        public readonly ?string $message,
        public readonly array $details,
    ) {
    }

    /**
     * Parses a raw response body as either error document.
     *
     * @param string|null $body the raw response body, which may be null, empty, or not JSON at all
     */
    public static function parse(?string $body): self
    {
        $nothing = new self(null, null, []);
        if ($body === null || trim($body) === '') {
            return $nothing;
        }

        try {
            $root = json_decode($body, false, 512, JSON_THROW_ON_ERROR);
        } catch (\JsonException) {
            return $nothing;
        }

        if (!$root instanceof \stdClass) {
            return $nothing;
        }

        // The Hub's own refusal. Looked for first: a body carrying "error" is unambiguously this one.
        $error = self::property($root, 'error');
        if ($error instanceof \stdClass) {
            return new self(self::readString($error, 'code'), self::readString($error, 'message'), []);
        }

        // Parlam's own error body, relayed unchanged. The code is on internalCode; it is also copied onto
        // message for callers reading only the usual field. Servers older than 2026-12-13 left internalCode
        // empty for their backend-error.* refusals and put the key in message: the key is the code then.
        $message = self::readString($root, 'message');
        $code = self::readString($root, 'internalCode');
        if ($code === null && $message !== null && preg_match(self::BACKEND_ERROR_KEY, $message) === 1) {
            $code = $message;
        }

        return new self($code, $message, self::readDetails($root));
    }

    /**
     * Case-insensitive lookup: a body that has been through a gateway or a hand-written fixture is not
     * something to be pedantic about when the alternative is losing the code entirely.
     */
    private static function property(\stdClass $object, string $name): mixed
    {
        foreach (get_object_vars($object) as $key => $value) {
            if (strcasecmp((string) $key, $name) === 0) {
                return $value;
            }
        }

        return null;
    }

    private static function readString(\stdClass $object, string $name): ?string
    {
        $value = self::property($object, $name);

        return is_string($value) ? self::nullIfBlank($value) : null;
    }

    /**
     * `messageDetails`: the `key=value` lines Parlam attaches to a machine-readable rejection. Anything that
     * is not an array of strings is not something this SDK will guess at.
     *
     * @return list<string>
     */
    private static function readDetails(\stdClass $root): array
    {
        $details = self::property($root, 'messageDetails');
        if (!is_array($details)) {
            return [];
        }

        $lines = [];
        foreach ($details as $item) {
            if (!is_string($item)) {
                continue;
            }

            $line = self::nullIfBlank($item);
            if ($line !== null) {
                $lines[] = $line;
            }
        }

        return $lines;
    }

    /** An empty string in a JSON field carries no more information than a missing one. */
    private static function nullIfBlank(string $value): ?string
    {
        return trim($value) === '' ? null : $value;
    }
}
