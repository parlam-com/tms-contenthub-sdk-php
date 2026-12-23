<?php

declare(strict_types=1);

namespace Parlam\TMS\ContentHub\SDK\Models;

use Parlam\TMS\ContentHub\SDK\Internal\JsonObject;

/**
 * Descriptor of a temporary file uploaded with `files()->uploadTempFile*()`. Its {@see $id} is the value
 * you pass as {@see SourceFileDto::$tempFileId} (or {@see ResourceFileDto::$tempFileId}) when creating a
 * project from files. Temporary files expire after 24 hours if not attached to a project.
 */
final class StoredFileDto
{
    /**
     * @param int         $id           internal identifier of the stored file
     * @param string      $fileGuid     GUID of the stored file in blob storage (wire name `fileGUID`)
     * @param string      $fileName     original filename, including its extension
     * @param string      $domain       storage domain / container the file belongs to
     * @param string|null $contentType  MIME type of the file, or null if unknown
     * @param string      $extension    file extension, without the leading dot
     * @param string      $url          direct URL for downloading the stored file
     * @param string      $thumbnailUrl URL of a thumbnail preview, when available
     * @param int         $length       size of the file in bytes
     */
    public function __construct(
        public readonly int $id,
        public readonly string $fileGuid = '',
        public readonly string $fileName = '',
        public readonly string $domain = '',
        public readonly ?string $contentType = null,
        public readonly string $extension = '',
        public readonly string $url = '',
        public readonly string $thumbnailUrl = '',
        public readonly int $length = 0,
    ) {
    }

    /** @internal */
    public static function fromJson(JsonObject $json): self
    {
        return new self(
            $json->int('id'),
            $json->string('fileGUID'),
            $json->string('fileName'),
            $json->string('domain'),
            $json->nullableString('contentType'),
            $json->string('extension'),
            $json->string('url'),
            $json->string('thumbnailUrl'),
            $json->int('length'),
        );
    }
}
