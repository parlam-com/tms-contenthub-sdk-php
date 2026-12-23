<?php

declare(strict_types=1);

namespace Parlam\TMS\ContentHub\SDK\Models;

use Parlam\TMS\ContentHub\SDK\Internal\JsonObject;

/**
 * A translation workflow this token's Content Hub profile is authorised for.
 */
final class WorkflowDto
{
    /**
     * @param int                  $id                  unique workflow identifier; the `workflowId` argument of
     *                                                  project and catalog operations
     * @param string               $name                human-readable workflow name
     * @param int|null             $forcedContentTypeId when the workflow forces a single content type, its id
     *                                                  (and `$contentTypes` holds exactly that one); otherwise null
     * @param list<ContentTypeDto> $contentTypes        content types available for this workflow
     * @param list<CostCenterDto>  $costCenters         cost centers available for this workflow (scoped to its
     *                                                  department); empty when it has no department
     */
    public function __construct(
        public readonly int $id,
        public readonly string $name,
        public readonly ?int $forcedContentTypeId = null,
        public readonly array $contentTypes = [],
        public readonly array $costCenters = [],
    ) {
    }

    /** @internal */
    public static function fromJson(JsonObject $json): self
    {
        return new self(
            $json->int('id'),
            $json->string('name'),
            $json->nullableInt('forcedContentTypeId'),
            $json->list('contentTypes', ContentTypeDto::fromJson(...)),
            $json->list('costCenters', CostCenterDto::fromJson(...)),
        );
    }
}
