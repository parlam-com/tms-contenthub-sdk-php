<?php

declare(strict_types=1);

namespace Parlam\TMS\ContentHub\SDK\Models;

use Parlam\TMS\ContentHub\SDK\Internal\JsonObject;

/**
 * Translated version of a structured content item submitted at project creation. The structure mirrors
 * the original item with translated segment values.
 */
final class TranslatedItemDto
{
    /**
     * @param string                     $targetLanguageIsoCode target language code
     * @param string                     $key                   caller-defined item key, returned unchanged; use it
     *                                                          to match items back to your records
     * @param string                     $name                  display name of the item
     * @param list<ContextDto>|null      $context               item-level context hints provided at creation
     * @param string|null                $icon                  icon identifier provided at creation
     * @param list<TranslatedSegmentDto> $segments              translated segments
     */
    public function __construct(
        public readonly string $targetLanguageIsoCode,
        public readonly string $key,
        public readonly string $name,
        public readonly ?array $context = null,
        public readonly ?string $icon = null,
        public readonly array $segments = [],
    ) {
    }

    /** @internal */
    public static function fromJson(JsonObject $json): self
    {
        return new self(
            $json->string('targetLanguageIsoCode'),
            $json->string('key'),
            $json->string('name'),
            $json->nullableList('context', ContextDto::fromJson(...)),
            $json->nullableString('icon'),
            $json->list('segments', TranslatedSegmentDto::fromJson(...)),
        );
    }
}
