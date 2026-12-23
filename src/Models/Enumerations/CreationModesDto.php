<?php

declare(strict_types=1);

namespace Parlam\TMS\ContentHub\SDK\Models\Enumerations;

/**
 * How a project was created, which decides where its translated content comes back from.
 *
 * Numeric on the wire. The cases mirror the API's own `PublicCreationModesDto` one to one, so the values
 * start at 1; never renumber them.
 */
enum CreationModesDto: int
{
    /** Created from files: the translated content arrives in `TranslatedContentDto::$files`. */
    case Files = 1;

    /** Created from structured items: the translated content arrives in `TranslatedContentDto::$items`. */
    case Items = 2;
}
