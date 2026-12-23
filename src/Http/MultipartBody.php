<?php

declare(strict_types=1);

namespace Parlam\TMS\ContentHub\SDK\Http;

use Psr\Http\Message\StreamFactoryInterface;
use Psr\Http\Message\StreamInterface;

/**
 * Builds the one-part `multipart/form-data` body the upload endpoint reads (`file`).
 *
 * The body is assembled in a `php://temp` stream, which stays in memory for small files and spills to a
 * temporary file beyond 2 MB, so uploading a large file does not need it to fit in memory twice. It is
 * built here rather than with a multipart library so the SDK depends on nothing but the PSR interfaces.
 *
 * @internal
 */
final class MultipartBody
{
    private const CHUNK_SIZE = 65536;

    /**
     * @param StreamInterface $body        the complete multipart body, rewound
     * @param string          $contentType the `Content-Type` header value, boundary included
     */
    private function __construct(
        public readonly StreamInterface $body,
        public readonly string $contentType,
    ) {
    }

    /**
     * @param StreamInterface|resource $content     the file contents, read from their current position
     * @param string                   $filename    the file name, including extension
     * @param string                   $contentType the part's MIME type
     */
    public static function forFile(
        StreamFactoryInterface $streamFactory,
        mixed $content,
        string $filename,
        string $contentType,
    ): self {
        $boundary = '----ParlamTmsContentHubSdk' . bin2hex(random_bytes(12));
        $buffer = fopen('php://temp', 'w+b');
        if ($buffer === false) {
            throw new \RuntimeException('Could not open a temporary stream for the upload.');
        }

        fwrite($buffer, '--' . $boundary . "\r\n");
        fwrite($buffer, 'Content-Disposition: form-data; name="file"; ' . self::filenameParameters($filename) . "\r\n");
        fwrite($buffer, 'Content-Type: ' . self::headerSafe($contentType) . "\r\n\r\n");

        if ($content instanceof StreamInterface) {
            while (!$content->eof()) {
                $chunk = $content->read(self::CHUNK_SIZE);
                if ($chunk === '') {
                    break;
                }
                fwrite($buffer, $chunk);
            }
        } elseif (is_resource($content)) {
            if (stream_copy_to_stream($content, $buffer) === false) {
                throw new \RuntimeException('Could not read the file contents to upload.');
            }
        } else {
            throw new \InvalidArgumentException('content must be a PSR-7 stream or a readable stream resource.');
        }

        fwrite($buffer, "\r\n--" . $boundary . "--\r\n");
        rewind($buffer);

        return new self(
            $streamFactory->createStreamFromResource($buffer),
            'multipart/form-data; boundary=' . $boundary,
        );
    }

    /**
     * The `filename` parameter as the server's .NET header parser reads it. ASCII names travel as a quoted
     * string. Anything else travels the way .NET's own multipart content writes it: an RFC 2047 encoded
     * word in `filename` (which `ContentDispositionHeaderValue.FileName` decodes) plus an RFC 5987
     * `filename*` for every other reader.
     */
    public static function filenameParameters(string $filename): string
    {
        $filename = str_replace(["\r", "\n"], '', $filename);

        if (preg_match('/^[\x20-\x7E]*$/D', $filename) === 1) {
            return 'filename="' . addcslashes($filename, '"\\') . '"';
        }

        return 'filename="=?utf-8?B?' . base64_encode($filename) . '?="; filename*=utf-8\'\'' . rawurlencode($filename);
    }

    private static function headerSafe(string $value): string
    {
        return str_replace(["\r", "\n"], '', $value);
    }
}
