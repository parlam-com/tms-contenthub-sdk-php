<?php

declare(strict_types=1);

namespace Parlam\TMS\ContentHub\SDK\Models;

use Parlam\TMS\ContentHub\SDK\Internal\JsonObject;
use Parlam\TMS\ContentHub\SDK\Models\Enumerations\SegmentTypesDto;

/**
 * Translated version of a single segment, returned within a {@see TranslatedItemDto}.
 */
final class TranslatedSegmentDto
{
    /**
     * @param string               $key       caller-defined segment key, returned unchanged
     * @param string               $value     the translated text (may contain HTML for {@see SegmentTypesDto::Html})
     * @param SegmentTypesDto|null $type      content type of the value (`null` when newer than this SDK)
     * @param int                  $typeValue the raw wire value of the type
     * @param list<ContextDto>|null $context  context hints provided at creation, returned as-is
     */
    public function __construct(
        public readonly string $key,
        public readonly string $value,
        public readonly ?SegmentTypesDto $type,
        public readonly int $typeValue,
        public readonly ?array $context = null,
    ) {
    }

    /** @internal */
    public static function fromJson(JsonObject $json): self
    {
        $type = $json->int('type');

        return new self(
            $json->string('key'),
            $json->string('value'),
            SegmentTypesDto::tryFrom($type),
            $type,
            $json->nullableList('context', ContextDto::fromJson(...)),
        );
    }
}
