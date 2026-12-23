<?php

declare(strict_types=1);

namespace Parlam\TMS\ContentHub\SDK;

/**
 * Zone to base URL, hard-coded in the package. This is what lets the token be the only thing an
 * integrator configures: the zone is in the token, and the address of that zone's Content Hub is in here.
 *
 * **Why hard-coded rather than configured.** A base URL is not a secret and not a decision a customer
 * should have to get right. The zone in the token already names the deployment that issued it, so asking
 * for the URL as well asks the integrator to restate something the credential already says, consistently,
 * in every environment, forever. The most common integration failure this removes is a token from one zone
 * pointed at another: it authenticates nowhere and the error blames the credential.
 *
 * **These are Content Hub addresses.** The Hub is the only bridge between the outside world and Parlam,
 * so this SDK talks to the Hub's `REST_API` connector, which relays Parlam's public API unchanged under
 * the same paths. The connector is deployed as `api-rest-contenthub.{region}.parlam.com`. It does not follow the `api-{connector}-contenthub` pattern literally:
 * `REST_API` would give `api-rest-api-contenthub`, a host that does not exist. Hosts are listed here as
 * deployed, never derived from a pattern.
 *
 * **A zone that is absent is absent on purpose.** There is no pattern here an unknown zone could be
 * substituted into: guessing `https://api-rest-contenthub.{zone}.parlam.com` for a zone nobody has
 * deployed would turn a configuration mistake into a DNS failure, a TLS failure or, worst, a request to a
 * host that answers. A zone not in this table fails when the credentials are built, before any call.
 *
 * - `us`: the zone exists as a name and tokens can carry it, but the deployment is not there yet. Until
 *   it is, a `hub_us_` token is refused by name.
 *
 * Any other address (a test double, a proxy, a zone newer than this package) belongs in
 * {@see ParlamTmsContentHubCredentials::withBaseUrl()}, not here.
 */
final class TmsContentHubZoneMap
{
    /** The Western Europe deployment. */
    public const EUROPE_WEST_ZONE = 'ew';

    /**
     * The table itself, keyed by lowercase zone. Lookups are case-insensitive: tokens are minted with the
     * zone already lowercased, so a difference in case can only come from a human retyping one, and
     * refusing that would be pedantry with no security value.
     *
     * @var array<string, string>
     */
    private const BASE_URLS = [
        self::EUROPE_WEST_ZONE => 'https://api-rest-contenthub.eu.parlam.com',

        // The us zone is not deployed yet. Until it is, a hub_us_ token is refused, by name, when the
        // credentials are built, instead of being sent to a host that was never stood up.
        // 'us' => 'https://api-rest-contenthub.us.parlam.com',
    ];

    private function __construct()
    {
    }

    /**
     * Every zone this package can reach without an override, in no particular order. Public so that the
     * failure for an unknown zone can list them, and so a test can pin the table rather than describe it.
     *
     * @return list<string>
     */
    public static function knownZones(): array
    {
        return array_keys(self::BASE_URLS);
    }

    /**
     * Resolves the base URL of a zone's Content Hub.
     *
     * @param string|null $zone the zone segment read out of a token by {@see TmsContentHubTokens::tryParseZone()}
     *
     * @return string|null that zone's base URL (without a trailing slash), or `null` for a zone this
     *                     package does not know, which is a refusal and never a fallback
     */
    public static function tryGetBaseUrl(?string $zone): ?string
    {
        if ($zone === null || trim($zone) === '') {
            return null;
        }

        return self::BASE_URLS[strtolower($zone)] ?? null;
    }
}
