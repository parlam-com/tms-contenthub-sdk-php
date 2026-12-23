<?php

declare(strict_types=1);

namespace Parlam\TMS\ContentHub\SDK\Models;

use Parlam\TMS\ContentHub\SDK\Internal\JsonObject;

/**
 * A filter available for a file extension. Obtained from `catalogs()->getFiltersByExtension()` and passed
 * back per file as {@see SourceFileDto::$filterKey} when creating a project from files.
 */
final class FileFilterDto
{
    /**
     * @param string $key   opaque identifier to pass as {@see SourceFileDto::$filterKey}
     * @param string $label human-readable filter name (e.g. `Microsoft Office (DOCX, XLSX, PPTX)`)
     */
    public function __construct(
        public readonly string $key,
        public readonly string $label,
    ) {
    }

    /** @internal */
    public static function fromJson(JsonObject $json): self
    {
        return new self($json->string('key'), $json->string('label'));
    }
}
