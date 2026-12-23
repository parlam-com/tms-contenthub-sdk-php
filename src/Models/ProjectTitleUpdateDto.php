<?php

declare(strict_types=1);

namespace Parlam\TMS\ContentHub\SDK\Models;

/**
 * Request body for updating a project's title.
 */
final class ProjectTitleUpdateDto implements \JsonSerializable
{
    /**
     * @param string $name the new project title; must be non-empty
     */
    public function __construct(
        public readonly string $name,
    ) {
    }

    /**
     * @return array<string, mixed>
     */
    public function jsonSerialize(): array
    {
        return ['name' => $this->name];
    }
}
