<?php

declare(strict_types=1);

namespace Parlam\TMS\ContentHub\SDK\Models;

use Parlam\TMS\ContentHub\SDK\Internal\Json;

/**
 * Reference to a source file previously uploaded with `files()->uploadTempFile*()`.
 */
final class SourceFileDto implements \JsonSerializable
{
    /**
     * @param int         $tempFileId the {@see StoredFileDto::$id} returned by the upload; temporary files
     *                                expire after 24 hours
     * @param string      $filename   display filename used inside the project (may differ from the upload name)
     * @param string|null $filterKey  a {@see FileFilterDto::$key} from `getFiltersByExtension()`; null lets the
     *                                platform pick the default filter for the extension. Files whose extension
     *                                has no filter are attached as-is (no extraction, no merge-back)
     */
    public function __construct(
        public readonly int $tempFileId,
        public readonly string $filename,
        public readonly ?string $filterKey = null,
    ) {
    }

    /**
     * @return array<string, mixed>
     */
    public function jsonSerialize(): array
    {
        return Json::withoutNulls([
            'tempFileId' => $this->tempFileId,
            'filename' => $this->filename,
            'filterKey' => $this->filterKey,
        ]);
    }
}
