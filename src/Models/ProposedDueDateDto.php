<?php

declare(strict_types=1);

namespace Parlam\TMS\ContentHub\SDK\Models;

use Parlam\TMS\ContentHub\SDK\Internal\JsonObject;

/**
 * Workflow-estimated due date for a new project.
 */
final class ProposedDueDateDto
{
    /**
     * @param \DateTimeImmutable $proposedDueDateUtc proposed due date (UTC), calculated from the workflow's SLA
     *                                               rules and the current time; word count is not factored in
     */
    public function __construct(
        public readonly \DateTimeImmutable $proposedDueDateUtc,
    ) {
    }

    /** @internal */
    public static function fromJson(JsonObject $json): self
    {
        return new self($json->dateTime('proposedDueDateUtc'));
    }
}
