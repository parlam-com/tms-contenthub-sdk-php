<?php

declare(strict_types=1);

namespace Parlam\TMS\ContentHub\SDK\Models\Enumerations;

/**
 * Operational state of a single language version within its current {@see LanguageVersionPhasesDto}.
 *
 * Numeric on the wire. The cases mirror the API's own `PublicJobStatesDto` one to one: same names, same
 * values. Never renumber them.
 */
enum LanguageVersionStatesDto: int
{
    /** The language version has just entered the phase and has not started yet. */
    case Initialized = 0;

    /** The language version is actively being worked on. */
    case InProgress = 1;

    /**
     * The phase completed successfully. In the Delivery phase it means delivery was confirmed; content waiting
     * to be delivered reads InProgress.
     */
    case Completed = 2;

    /**
     * An error occurred. The project manager has been notified. In the Delivery phase it is also what a reported
     * delivery error looks like: the language version can still be confirmed, and may keep reading Error after.
     */
    case Error = 3;

    /** The language version was paused by the caller. It can be resumed later. */
    case Suspended = 4;
}
