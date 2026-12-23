<?php

declare(strict_types=1);

namespace Parlam\TMS\ContentHub\SDK\Models;

use Parlam\TMS\ContentHub\SDK\Internal\Json;

/**
 * Request body for updating a project's due date.
 */
final class ProjectDueDateUpdateDto implements \JsonSerializable
{
    /**
     * @param \DateTimeInterface $dueDateUtc the new due date; sent as ISO 8601 in UTC
     */
    public function __construct(
        public readonly \DateTimeInterface $dueDateUtc,
    ) {
    }

    /**
     * @return array<string, mixed>
     */
    public function jsonSerialize(): array
    {
        return ['dueDateUtc' => Json::date($this->dueDateUtc)];
    }
}
