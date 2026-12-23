<?php

declare(strict_types=1);

namespace Parlam\TMS\ContentHub\SDK\Http;

/**
 * The standard name of an HTTP status, used to word exception messages.
 *
 * Deliberately a fixed table and not the response's reason phrase: this connector has no reason-phrase
 * contract, a server or proxy is free to write anything in the status line, and HTTP/2 carries none.
 *
 * @internal
 */
final class HttpStatus
{
    private const NAMES = [
        400 => 'Bad Request',
        401 => 'Unauthorized',
        402 => 'Payment Required',
        403 => 'Forbidden',
        404 => 'Not Found',
        405 => 'Method Not Allowed',
        406 => 'Not Acceptable',
        407 => 'Proxy Authentication Required',
        408 => 'Request Timeout',
        409 => 'Conflict',
        410 => 'Gone',
        411 => 'Length Required',
        412 => 'Precondition Failed',
        413 => 'Content Too Large',
        414 => 'URI Too Long',
        415 => 'Unsupported Media Type',
        422 => 'Unprocessable Content',
        423 => 'Locked',
        425 => 'Too Early',
        428 => 'Precondition Required',
        429 => 'Too Many Requests',
        431 => 'Request Header Fields Too Large',
        451 => 'Unavailable For Legal Reasons',
        500 => 'Internal Server Error',
        501 => 'Not Implemented',
        502 => 'Bad Gateway',
        503 => 'Service Unavailable',
        504 => 'Gateway Timeout',
        505 => 'HTTP Version Not Supported',
        507 => 'Insufficient Storage',
        508 => 'Loop Detected',
        511 => 'Network Authentication Required',
    ];

    private function __construct()
    {
    }

    /** `403 Forbidden`, or just `499` for a status without a standard name. */
    public static function describe(int $status): string
    {
        $name = self::NAMES[$status] ?? null;

        return $name === null ? (string) $status : $status . ' ' . $name;
    }
}
