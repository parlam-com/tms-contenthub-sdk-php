<?php

declare(strict_types=1);

namespace Parlam\TMS\ContentHub\SDK;

/**
 * The token handed to {@see ParlamTmsContentHubCredentials} cannot be routed: it is not shaped like a
 * Content Hub token, or it names a zone this package has no address for.
 *
 * **It is thrown when the credentials are built, before anything is sent.** The alternative (accept the
 * token, build some URL out of it and let the first call fail) turns a typo into a DNS error, a TLS error
 * or a request against a host that has no idea who the caller is, and every one of those reads as
 * "Parlam is down" rather than "this token is for a zone I cannot reach".
 *
 * **It is an {@see \InvalidArgumentException} because that is what it is.** The value supplied is
 * unusable, it is detected while validating it, and nothing was attempted. Callers that want to tell
 * "unroutable token" from "empty string" catch this type and read {@see getZone()}.
 */
class ParlamTmsContentHubTokenException extends \InvalidArgumentException
{
    /**
     * @param string $message       what is wrong with the token, in the terms the integrator configured it in
     * @param string $parameterName the offending parameter
     * @param string $zone          the zone read out of the token, or the empty string when none could be
     */
    public function __construct(
        string $message,
        private readonly string $parameterName = 'token',
        private readonly string $zone = '',
    ) {
        parent::__construct($message);
    }

    /**
     * The zone segment read out of the token, or the empty string when the token was not shaped like a
     * Content Hub token at all, in which case there was nothing to read and no zone to report.
     */
    public function getZone(): string
    {
        return $this->zone;
    }

    /** The name of the offending parameter (`token`). */
    public function getParameterName(): string
    {
        return $this->parameterName;
    }
}
