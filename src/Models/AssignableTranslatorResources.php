<?php

declare(strict_types=1);

namespace Parlam\TMS\ContentHub\SDK\Models;

/**
 * Well-known {@see ProjectAssignmentInstructionDto::$assignableTranslatorResourceId} values for
 * meta-instructions that do not correspond to a concrete resource in the `getTranslators()` catalog.
 * The only other meta-value is `null` (DoNotAssign), which leaves the job unassigned.
 */
final class AssignableTranslatorResources
{
    /**
     * Delegates the assignment decision to the workflow's own rules (the same behaviour as omitting the
     * instruction).
     */
    public const WORKFLOW_DEFAULT = 'W';

    private function __construct()
    {
    }
}
