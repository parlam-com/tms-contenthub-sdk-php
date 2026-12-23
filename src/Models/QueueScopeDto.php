<?php

declare(strict_types=1);

namespace Parlam\TMS\ContentHub\SDK\Models;

use Parlam\TMS\ContentHub\SDK\Internal\JsonObject;

/**
 * Which projects a user of your system may see beyond their own, by the rule Parlam applies to its own
 * project list. Everyone sees the projects they own.
 */
final class QueueScopeDto
{
    /**
     * @param bool      $isAccountAdmin whether the user is an Owner or Admin of the Parlam account: they see every
     *                                  project
     * @param list<int> $pmWorkflowIds  the workflows of your token whose department the user is a project
     *                                  manager of: they see every project of those workflows. Every authorised
     *                                  workflow when `$isAccountAdmin` is true
     */
    public function __construct(
        public readonly bool $isAccountAdmin,
        public readonly array $pmWorkflowIds = [],
    ) {
    }

    /** @internal */
    public static function fromJson(JsonObject $json): self
    {
        return new self($json->bool('isAccountAdmin'), $json->intList('pmWorkflowIds'));
    }
}
