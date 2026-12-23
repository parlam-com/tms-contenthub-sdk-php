<?php

declare(strict_types=1);

namespace Parlam\TMS\ContentHub\SDK\Models;

use Parlam\TMS\ContentHub\SDK\Internal\JsonObject;

/**
 * A cost center available for a workflow. Cost centers are scoped to the workflow's department, so this
 * list contains exactly the cost centers a project created through the workflow may use.
 */
final class CostCenterDto
{
    /**
     * @param int    $id   unique cost center identifier; pass as `costCenterId` when creating a project
     * @param string $name human-readable cost center name (e.g. `Marketing 2026`)
     */
    public function __construct(
        public readonly int $id,
        public readonly string $name,
    ) {
    }

    /** @internal */
    public static function fromJson(JsonObject $json): self
    {
        return new self($json->int('id'), $json->string('name'));
    }
}
