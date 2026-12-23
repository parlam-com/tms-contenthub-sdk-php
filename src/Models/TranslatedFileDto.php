<?php

declare(strict_types=1);

namespace Parlam\TMS\ContentHub\SDK\Models;

use Parlam\TMS\ContentHub\SDK\Internal\JsonObject;

/**
 * Reference to a translated file, including a direct download URL.
 */
final class TranslatedFileDto
{
    /**
     * @param string $targetLanguageIsoCode target language code of this file
     * @param string $filename              filename of the translated file (may include a language suffix)
     * @param string $downloadUrl           time-limited pre-signed URL; download the file promptly
     */
    public function __construct(
        public readonly string $targetLanguageIsoCode,
        public readonly string $filename,
        public readonly string $downloadUrl,
    ) {
    }

    /** @internal */
    public static function fromJson(JsonObject $json): self
    {
        return new self(
            $json->string('targetLanguageIsoCode'),
            $json->string('filename'),
            $json->string('downloadUrl'),
        );
    }
}
