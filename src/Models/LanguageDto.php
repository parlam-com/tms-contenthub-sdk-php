<?php

declare(strict_types=1);

namespace Parlam\TMS\ContentHub\SDK\Models;

use Parlam\TMS\ContentHub\SDK\Internal\JsonObject;

/**
 * A language of a workflow, in the code your token speaks.
 */
final class LanguageDto
{
    /**
     * @param string $isoCode the language code to send for this workflow: your own code when your token has a
     *                        language mapping, otherwise the platform BCP 47 / ISO 639-1 code (`en`, `de-DE`).
     *                        Send it back verbatim as `sourceLanguageIsoCode` or in `targetLanguageIsoCodes`
     * @param string $name    display name of the language in English (`English`, `Spanish`), for pickers
     */
    public function __construct(
        public readonly string $isoCode,
        public readonly string $name,
    ) {
    }

    /** @internal */
    public static function fromJson(JsonObject $json): self
    {
        return new self($json->string('isoCode'), $json->string('name'));
    }
}
