<?php

declare(strict_types=1);

namespace Parlam\TMS\ContentHub\SDK\Models\Enumerations;

/**
 * The kind of assignable translator resource represented by an
 * {@see \Parlam\TMS\ContentHub\SDK\Models\AssignableTranslatorResourceDto} node.
 *
 * Numeric on the wire, mirroring the API's own `AssignableTranslatorResourceTypesDto`. Never renumber.
 */
enum AssignableTranslatorResourceTypesDto: int
{
    /** An external translation provider connector. */
    case Provider = 0;

    /** A machine-translation profile. */
    case MTProfile = 1;

    /** A RAG (retrieval-augmented generation) profile. */
    case RagProfile = 2;

    /** An individual human translator. */
    case User = 3;

    /** A group of translators. */
    case Group = 4;

    /** Automatic selection of the best-matching resource (smart assignment). */
    case SmartAssignment = 5;

    /** Delegate the assignment to the workflow's own configured rules. */
    case WorkflowDefault = 6;
}
