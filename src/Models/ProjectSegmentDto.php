<?php

declare(strict_types=1);

namespace Parlam\TMS\ContentHub\SDK\Models;

use Parlam\TMS\ContentHub\SDK\Internal\Json;
use Parlam\TMS\ContentHub\SDK\Models\Enumerations\SegmentTypesDto;

/**
 * A single translatable string within a content item.
 */
final class ProjectSegmentDto implements \JsonSerializable
{
    /**
     * @param string                $key     caller-defined segment identifier, unique within the item; returned
     *                                       unchanged with the translations (e.g. `title`, `cta-button`)
     * @param string                $value   the source text; may contain HTML for {@see SegmentTypesDto::Html}
     * @param SegmentTypesDto       $type    content type of the value; sent as its number
     * @param list<ContextDto>|null $context optional context hints shown to the translator
     */
    public function __construct(
        public readonly string $key,
        public readonly string $value,
        public readonly SegmentTypesDto $type = SegmentTypesDto::Text,
        public readonly ?array $context = null,
    ) {
    }

    /**
     * @return array<string, mixed>
     */
    public function jsonSerialize(): array
    {
        return Json::withoutNulls([
            'key' => $this->key,
            'value' => $this->value,
            'type' => $this->type->value,
            'context' => $this->context,
        ]);
    }
}
