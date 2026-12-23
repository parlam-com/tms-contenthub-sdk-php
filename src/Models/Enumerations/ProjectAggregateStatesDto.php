<?php

declare(strict_types=1);

namespace Parlam\TMS\ContentHub\SDK\Models\Enumerations;

/**
 * Aggregate state of a project as a whole.
 *
 * Numeric on the wire. The cases mirror the API's own `PublicProjectStatesDto` one to one: same names, same
 * values, gaps included (there is no 1 or 9). Never renumber them.
 *
 * This is the project-level state: a project stays in {@see self::Execution} for its whole working life,
 * so it says nothing about translation progress. To know whether a target language can be picked up, read
 * its language version's phase and state instead.
 */
enum ProjectAggregateStatesDto: int
{
    /** No state set. */
    case Undefined = 0;

    /** The project is being set up and is not yet in execution. */
    case Initializing = 2;

    /** Waiting for a project manager to approve it. */
    case PendingApproval = 3;

    /** Rejected; it will not be translated. */
    case Rejected = 4;

    /** Being translated. This is the normal in-flight state. */
    case Execution = 5;

    /** Cancelled. */
    case Cancelled = 6;

    /** Waiting for budget approval. */
    case PendingBudgetApproval = 7;

    /**
     * Waiting for the account's words balance: the words it needs are not covered, so it has not started and
     * nobody can work on it. It starts on its own, in arrival order, when words are added to the account.
     */
    case BlockedForBalance = 8;

    /** Finished: every target language was delivered and confirmed. */
    case Completed = 10;
}
