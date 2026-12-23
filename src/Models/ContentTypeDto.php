<?php

declare(strict_types=1);

namespace Parlam\TMS\ContentHub\SDK\Models;

use Parlam\TMS\ContentHub\SDK\Internal\JsonObject;

/**
 * A content type available for a workflow. Content types steer which file-filter profile and translation
 * memories are used.
 */
final class ContentTypeDto
{
    /**
     * @param int    $id   unique content type identifier; pass as `contentTypeId` when creating a project
     * @param string $name human-readable content type name (e.g. `Legal documents`)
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
