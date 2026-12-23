<?php

declare(strict_types=1);

namespace Parlam\TMS\ContentHub\SDK\Api;

use Parlam\TMS\ContentHub\SDK\Http\MultipartBody;
use Parlam\TMS\ContentHub\SDK\Http\Transport;
use Parlam\TMS\ContentHub\SDK\Internal\JsonObject;
use Parlam\TMS\ContentHub\SDK\Models\StoredFileDto;
use Parlam\TMS\ContentHub\SDK\ParlamTmsContentHubApiException;
use Psr\Http\Client\ClientExceptionInterface;
use Psr\Http\Message\StreamInterface;

/**
 * Temporary file uploads. Obtained from {@see \Parlam\TMS\ContentHub\SDK\ParlamTmsContentHubClient::files()}.
 *
 * Every upload posts `multipart/form-data` with one part named `file` to `POST public-api/v1/files` and
 * returns a {@see StoredFileDto} whose id is used as `tempFileId` when creating a project. Temporary files
 * expire after 24 hours if not referenced.
 */
final class FilesApi
{
    private const DEFAULT_CONTENT_TYPE = 'application/octet-stream';

    /** @internal */
    public function __construct(private readonly Transport $transport)
    {
    }

    /**
     * Uploads a source file from a stream and returns a temporary file reference. The stream is read from
     * its current position and is not closed.
     *
     * @param StreamInterface|resource $content     the file contents
     * @param string                   $filename    the file name, including extension
     * @param string|null              $contentType optional MIME type; defaults to `application/octet-stream`
     *
     * @throws \InvalidArgumentException    the content is not a stream, or the file name is empty
     * @throws ParlamTmsContentHubApiException
     * @throws ClientExceptionInterface
     */
    public function uploadTempFile(mixed $content, string $filename, ?string $contentType = null): StoredFileDto
    {
        if (!$content instanceof StreamInterface && !is_resource($content)) {
            throw new \InvalidArgumentException('content must be a PSR-7 stream or a readable stream resource.');
        }
        if (trim($filename) === '') {
            throw new \InvalidArgumentException('filename is required.');
        }

        $type = $contentType === null || trim($contentType) === '' ? self::DEFAULT_CONTENT_TYPE : $contentType;
        $multipart = MultipartBody::forFile($this->transport->streamFactory(), $content, $filename, $type);

        return $this->transport->postMultipart(
            'files',
            $multipart->body,
            $multipart->contentType,
            static fn (mixed $json): StoredFileDto => StoredFileDto::fromJson(JsonObject::from($json)),
        );
    }

    /**
     * Uploads a source file from an in-memory string of bytes and returns a temporary file reference.
     *
     * @param string      $data        the file contents (raw bytes)
     * @param string      $filename    the file name, including extension
     * @param string|null $contentType optional MIME type; defaults to `application/octet-stream`
     *
     * @throws \InvalidArgumentException    the file name is empty
     * @throws ParlamTmsContentHubApiException
     * @throws ClientExceptionInterface
     */
    public function uploadTempFileFromBytes(string $data, string $filename, ?string $contentType = null): StoredFileDto
    {
        if (trim($filename) === '') {
            throw new \InvalidArgumentException('filename is required.');
        }

        return $this->uploadTempFile($this->transport->streamFactory()->createStream($data), $filename, $contentType);
    }

    /**
     * Uploads a file from disk and returns a temporary file reference. Its base name is used as the upload
     * file name, and the file is closed afterwards whatever happens.
     *
     * @param string      $filePath    path to the file to upload
     * @param string|null $contentType optional MIME type; defaults to `application/octet-stream`
     *
     * @throws \InvalidArgumentException    the path is empty, or the file cannot be opened
     * @throws ParlamTmsContentHubApiException
     * @throws ClientExceptionInterface
     */
    public function uploadTempFileFromPath(string $filePath, ?string $contentType = null): StoredFileDto
    {
        if (trim($filePath) === '') {
            throw new \InvalidArgumentException('filePath is required.');
        }
        if (!is_file($filePath) || !is_readable($filePath)) {
            throw new \InvalidArgumentException(sprintf("File '%s' does not exist or cannot be read.", $filePath));
        }

        $handle = fopen($filePath, 'rb');
        if ($handle === false) {
            throw new \InvalidArgumentException(sprintf("File '%s' cannot be opened.", $filePath));
        }

        try {
            return $this->uploadTempFile($handle, basename($filePath), $contentType);
        } finally {
            fclose($handle);
        }
    }
}
