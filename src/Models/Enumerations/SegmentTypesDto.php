<?php

declare(strict_types=1);

namespace Parlam\TMS\ContentHub\SDK\Models\Enumerations;

/**
 * The content format of a segment's value.
 *
 * Numeric on the wire: the API rejects the member name (`"type":"Text"` is a 400). The cases mirror the
 * API's own `PublicSegmentTypesDto` one to one. Never renumber them.
 */
enum SegmentTypesDto: int
{
    /** Plain text, no markup. The default. */
    case Text = 0;

    /** HTML markup: tags are recognised and protected during translation. */
    case Html = 1;
}
