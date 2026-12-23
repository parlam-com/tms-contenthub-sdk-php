<?php

declare(strict_types=1);

namespace Parlam\TMS\ContentHub\SDK\Models;

/**
 * Reference to a resource (reference) file previously uploaded with `files()->uploadTempFile*()`.
 * Resource files are attached to the project for the translator to consult and are never translated.
 */
final class ResourceFileDto implements \JsonSerializable
{
    /**
     * @param int    $tempFileId the {@see StoredFileDto::$id} returned by the upload
     * @param string $filename   display filename used inside the project
     */
    public function __construct(
        public readonly int $tempFileId,
        public readonly string $filename,
    ) {
    }

    /**
     * @return array<string, mixed>
     */
    public function jsonSerialize(): array
    {
        return ['tempFileId' => $this->tempFileId, 'filename' => $this->filename];
    }
}
