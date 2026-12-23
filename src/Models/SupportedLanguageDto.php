<?php

declare(strict_types=1);

namespace Parlam\TMS\ContentHub\SDK\Models;

use Parlam\TMS\ContentHub\SDK\Internal\JsonObject;

/**
 * A language supported by the Parlam instance.
 */
final class SupportedLanguageDto
{
    /**
     * @param string $isoCode  BCP 47 / ISO 639-1 language code (e.g. `en`, `en-US`, `de-DE`); use it in
     *                         `sourceLanguageIsoCode` and `targetLanguageIsoCodes`
     * @param bool   $isSource whether this language can be used as a source language
     * @param bool   $isTarget whether this language can be used as a target language
     */
    public function __construct(
        public readonly string $isoCode,
        public readonly bool $isSource,
        public readonly bool $isTarget,
    ) {
    }

    /** @internal */
    public static function fromJson(JsonObject $json): self
    {
        return new self($json->string('isoCode'), $json->bool('isSource'), $json->bool('isTarget'));
    }
}
