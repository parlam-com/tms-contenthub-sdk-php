<?php

declare(strict_types=1);

namespace Parlam\TMS\ContentHub\SDK;

/**
 * The whole configuration of this SDK: one Content Hub token. The address it calls is derived from the
 * token's zone, so there is nothing else to supply and nothing else to get wrong.
 *
 * **One credential, and it is the Hub's.** A customer holds exactly one secret, issued by Parlam against a
 * Content Hub profile and revoked in one place. It travels as `Authorization: Bearer hub_{zone}_{secret}`.
 * The token stops at the Hub, which resolves it and tells Parlam who is calling over its own private leg,
 * so the secret never reaches Parlam itself.
 *
 * **Why there is no URL parameter.** The zone is inside the token on purpose, so that a call can be routed
 * before it can be validated, and this class uses it for exactly that: {@see TmsContentHubTokens::tryParseZone()}
 * reads it, {@see TmsContentHubZoneMap} turns it into an address. Nothing else about the token is read. An
 * unknown zone throws {@see ParlamTmsContentHubTokenException} here, at construction.
 *
 * **Why the override is a named factory and not a second constructor parameter.** A `(token, baseUrl)`
 * constructor would accept a call written for an older `(url, apiKey)` shape unchanged, in the wrong order,
 * sending the URL as the credential. {@see withBaseUrl()} makes "this call is not using the zone table"
 * read as such at the call site.
 */
final class ParlamTmsContentHubCredentials
{
    private string $token = '';
    private string $zone = '';
    private string $baseUrl = '';
    private bool $baseUrlWasOverridden = false;

    /**
     * Creates credentials from the Content Hub token alone, resolving the address from its zone.
     *
     * @param string $token the token issued for your profile: `hub_{zone}_{secret}`; surrounding
     *                      whitespace (a trailing newline copied from an e-mail) is trimmed
     *
     * @throws \InvalidArgumentException       the token is empty or whitespace
     * @throws ParlamTmsContentHubTokenException the token is not shaped like a Content Hub token, or its zone
     *                                        is not one this package has an address for
     */
    public function __construct(string $token)
    {
        $this->initialise($token, null);
    }

    /**
     * Creates credentials that call `$baseUrl` instead of the token's zone: for a test double, a proxy,
     * or a zone that exists before this package knows about it.
     *
     * The token still has to be a Content Hub token; only the address is taken on trust. Its zone is read
     * but not looked up, so a token whose zone this package has no address for is accepted here. The override
     * exists to move where the call goes, not to send any string as a credential.
     *
     * @param string $token   the token issued for your profile: `hub_{zone}_{secret}`
     * @param string $baseUrl absolute `http` or `https` base URL of the Content Hub to call; a trailing
     *                        slash is optional and a path prefix is kept
     *
     * @throws \InvalidArgumentException       the token or the URL is empty, or the URL is not an absolute
     *                                        http(s) URL
     * @throws ParlamTmsContentHubTokenException the token is not shaped like a Content Hub token
     */
    public static function withBaseUrl(string $token, string $baseUrl): self
    {
        $trimmed = trim($baseUrl);
        if ($trimmed === '') {
            throw new \InvalidArgumentException('Base url is required.');
        }

        // The scheme is checked, not just "does it parse", because a host and port without a scheme
        // ("hub.example.com:8443") is the single most likely thing somebody types here, and it would
        // otherwise fail at the socket with nothing to read.
        $scheme = parse_url($trimmed, PHP_URL_SCHEME);
        $host = parse_url($trimmed, PHP_URL_HOST);
        if (!is_string($scheme) || !in_array(strtolower($scheme), ['http', 'https'], true)
            || !is_string($host) || $host === '') {
            throw new \InvalidArgumentException(sprintf(
                "Base url '%s' is not an absolute http or https URL.",
                $baseUrl,
            ));
        }

        $credentials = (new \ReflectionClass(self::class))->newInstanceWithoutConstructor();
        $credentials->initialise($token, $trimmed);

        return $credentials;
    }

    /**
     * The Content Hub token, sent as `Authorization: Bearer {token}` on every request. Opaque: there is
     * nothing to read out of it beyond {@see getZone()}.
     */
    public function getToken(): string
    {
        return $this->token;
    }

    /** The zone segment read out of the token. Always present: a token without one is refused. */
    public function getZone(): string
    {
        return $this->zone;
    }

    /**
     * The Content Hub this client calls: that zone's entry in {@see TmsContentHubZoneMap}, or the value
     * supplied to {@see withBaseUrl()}. Always ends in a slash, so a base URL that carries a path prefix
     * keeps it.
     */
    public function getBaseUrl(): string
    {
        return $this->baseUrl;
    }

    /**
     * `true` when {@see getBaseUrl()} came from {@see withBaseUrl()} rather than from the zone table: the
     * first thing to look at when a call reaches the wrong place.
     */
    public function wasBaseUrlOverridden(): bool
    {
        return $this->baseUrlWasOverridden;
    }

    private function initialise(string $token, ?string $baseUrlOverride): void
    {
        $token = trim($token);
        if ($token === '') {
            throw new \InvalidArgumentException('Token is required.');
        }

        $zone = TmsContentHubTokens::tryParseZone($token);
        if ($zone === null) {
            throw new ParlamTmsContentHubTokenException(sprintf(
                "The value supplied is not a Content Hub token. Expected '%s{zone}_{secret}', as issued by "
                . 'Parlam for your Content Hub profile.',
                TmsContentHubTokens::TOKEN_PREFIX,
            ));
        }

        $this->token = $token;
        $this->zone = $zone;
        $this->baseUrlWasOverridden = $baseUrlOverride !== null;

        if ($baseUrlOverride !== null) {
            $this->baseUrl = self::withTrailingSlash($baseUrlOverride);

            return;
        }

        $resolved = TmsContentHubZoneMap::tryGetBaseUrl($zone);
        if ($resolved === null) {
            $known = TmsContentHubZoneMap::knownZones();
            sort($known, SORT_STRING);

            throw new ParlamTmsContentHubTokenException(
                sprintf(
                    "The token names zone '%s', which this SDK has no address for. Known zones: %s. "
                    . 'If the zone is real but newer than this package, call '
                    . 'ParlamTmsContentHubCredentials::withBaseUrl with its URL.',
                    $zone,
                    implode(', ', $known),
                ),
                'token',
                $zone,
            );
        }

        $this->baseUrl = self::withTrailingSlash($resolved);
    }

    /**
     * Normalises the base so that request paths append to it instead of replacing it, which would quietly
     * discard a path prefix in an overridden URL.
     */
    private static function withTrailingSlash(string $url): string
    {
        return str_ends_with($url, '/') ? $url : $url . '/';
    }
}
