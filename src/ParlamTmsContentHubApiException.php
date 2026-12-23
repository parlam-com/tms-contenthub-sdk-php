<?php

declare(strict_types=1);

namespace Parlam\TMS\ContentHub\SDK;

/**
 * Thrown when a call returns a non-success HTTP status (or a success whose body this SDK cannot read),
 * carrying everything the answer said: the status, the machine-readable code behind it, the specifics,
 * and the raw body.
 *
 * **{@see getErrorCode()} is the field to branch on.** The status alone cannot separate "your token was
 * revoked" from "this workflow is not on your list" (both are 403), and the prose next to it is written for
 * a person and may change. The code is a wire contract that does not; {@see ParlamTmsContentHubErrorCodes}
 * names the ones worth handling. (It is not {@see \Exception::getCode()}, which PHP reserves for an
 * integer; that one carries the HTTP status.)
 *
 * **Nothing here reads the HTTP reason phrase.** The connector this SDK calls has no reason-phrase
 * contract, and the reason phrase does not survive HTTP/2 in any case. The message is built from the
 * status, the code and the body's own sentence, in that order of trust.
 */
class ParlamTmsContentHubApiException extends \RuntimeException
{
    /** @var list<string> */
    private readonly array $details;

    /**
     * @param int               $statusCode   the HTTP status code returned by the API
     * @param string|null       $errorCode    the machine-readable code, or `null` when the body carried none
     * @param list<string>|null $details      the `key=value` specifics, or `null` for none
     * @param string|null       $responseBody the raw response body, if any
     * @param string            $message      a human-readable error message
     */
    public function __construct(
        private readonly int $statusCode,
        private readonly ?string $errorCode,
        ?array $details,
        private readonly ?string $responseBody,
        string $message,
        ?\Throwable $previous = null,
    ) {
        parent::__construct($message, $statusCode, $previous);
        $this->details = $details ?? [];
    }

    /** The HTTP status code returned by the API. */
    public function getStatusCode(): int
    {
        return $this->statusCode;
    }

    /**
     * The stable, machine-readable reason, when the answer carried one: the Hub's own `error.code` or
     * Parlam's `internalCode`. `null` when the failure came from somewhere that speaks neither (a gateway,
     * a proxy, a network appliance), in which case the status and the raw body are all there is.
     */
    public function getErrorCode(): ?string
    {
        return $this->errorCode;
    }

    /**
     * The `key=value` specifics Parlam attaches to a machine-readable rejection: the offending language
     * code, the profile, the workflow. Empty when the answer carried none; never `null`.
     *
     * @return list<string>
     */
    public function getDetails(): array
    {
        return $this->details;
    }

    /**
     * The value of one `key=value` detail (`reason`, `projectNumber`, `targetLanguage`, …), or `null` when the
     * answer did not carry it. The key is matched exactly; the first occurrence wins.
     */
    public function getDetail(string $key): ?string
    {
        foreach ($this->details as $line) {
            $separator = strpos($line, '=');
            if ($separator !== false && substr($line, 0, $separator) === $key) {
                return substr($line, $separator + 1);
            }
        }

        return null;
    }

    /**
     * `true` for a 409: the request was valid and the state of what it acts on refused it (a language version
     * still in transition, not suspended, not in Delivery, in error). Wait and retry, or ask a project
     * manager, rather than changing the request. A 400 means the opposite: retrying it unchanged fails again.
     */
    public function isConflict(): bool
    {
        return $this->statusCode === 409;
    }

    /** The raw response body, if one was returned and could be read. */
    public function getResponseBody(): ?string
    {
        return $this->responseBody;
    }
}
