<?php

declare(strict_types=1);

namespace Parlam\TMS\ContentHub\SDK\Models\Enumerations;

/**
 * Workflow phase of a single language version (one source to one target language). Language versions
 * progress through these phases in order.
 *
 * Numeric on the wire. The cases mirror the API's own `PublicJobPhasesDto` one to one, so the values start
 * at 1; never renumber them. This is the per-language signal reported by
 * {@see \Parlam\TMS\ContentHub\SDK\Models\LanguageVersionStatusDto::$phase}; it is not the state of the
 * project as a whole (see {@see ProjectAggregateStatesDto}).
 */
enum LanguageVersionPhasesDto: int
{
    /** The language version is being set up (files processed, TM lookups run). */
    case Creation = 1;

    /** The language version is waiting for or undergoing translator assignment. */
    case Assignment = 2;

    /** The content is actively being translated. */
    case Translation = 3;

    /** The translation is under linguistic review. */
    case Review = 4;

    /**
     * The language version is ready for delivery: the translated content can be retrieved and delivery
     * confirmed. While it waits the state is {@see LanguageVersionStatesDto::InProgress}; it becomes
     * {@see LanguageVersionStatesDto::Completed} once delivery is confirmed.
     */
    case Delivery = 5;
}
