<?php

declare(strict_types=1);

namespace Parlam\TMS\ContentHub\SDK;

/**
 * The only thing this SDK is allowed to read out of a Content Hub token: the zone segment of
 * `hub_{zone}_{secret}`, which names a deployment and nothing else.
 *
 * **Why a token can be read at all before it is valid.** The token is opaque and random (not a JWT,
 * nothing to verify locally) and this SDK has no way to check it. The zone is the deliberate exception:
 * it is in the token precisely so that a call can be *routed* before anything can validate it. A zone
 * names a deployment, not a customer, so it is not a secret and reading it leaks nothing.
 *
 * **What is not in there, and must never be guessed at.** There is no tenant in the token, on purpose:
 * a token ends up pasted into configuration files, tickets and screenshots, and reading an identity out
 * of a credential that has not been validated yet is a known class of bug. Whoever needs the tenant asks
 * the Hub. This class therefore has exactly one reader and will not grow a second.
 *
 * The same parse lives server-side, where tokens are minted. The shape it parses is frozen by the tokens
 * already in the field, not by either copy.
 */
final class TmsContentHubTokens
{
    /** The fixed first segment of every Content Hub token. */
    public const TOKEN_PREFIX = 'hub_';

    /**
     * Ceiling for the zone segment, matching the issuer's and the router's own readers. A longer run of
     * characters before the second underscore is not a zone this SDK has not heard of: it is a string
     * that is not a token.
     */
    public const MAX_ZONE_LENGTH = 16;

    private function __construct()
    {
    }

    /**
     * Reads the zone out of a token without validating the token itself, which is the only conclusion
     * anything is allowed to draw from an unvalidated credential.
     *
     * @param string|null $token the Content Hub token, as issued: `hub_{zone}_{secret}`
     *
     * @return string|null the zone segment, or `null` when the token is not shaped like one: a prefix
     *                     somebody typed, a legacy API key, an empty string, or a zone carrying a character
     *                     that would move where the segment ends
     */
    public static function tryParseZone(?string $token): ?string
    {
        if ($token === null || trim($token) === '' || !str_starts_with($token, self::TOKEN_PREFIX)) {
            return null;
        }

        $rest = substr($token, strlen(self::TOKEN_PREFIX));
        $separator = strpos($rest, '_');
        if ($separator === false || $separator < 1) {
            return null;
        }

        $candidate = substr($rest, 0, $separator);
        if (strlen($candidate) > self::MAX_ZONE_LENGTH || preg_match('/^[A-Za-z0-9]+$/D', $candidate) !== 1) {
            return null;
        }

        // A zone with an empty secret behind it is not a token, it is a prefix someone pasted badly.
        if (strlen($rest) <= $separator + 1) {
            return null;
        }

        return $candidate;
    }
}
