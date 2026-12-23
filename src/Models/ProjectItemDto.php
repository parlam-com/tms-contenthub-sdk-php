<?php

declare(strict_types=1);

namespace Parlam\TMS\ContentHub\SDK\Models;

use Parlam\TMS\ContentHub\SDK\Internal\Json;

/**
 * A logical unit of content to translate (an article, a product, a UI screen) containing one or more
 * translatable segments.
 */
final class ProjectItemDto implements \JsonSerializable
{
    /**
     * @param string                  $key      caller-defined identifier, unique within the project; returned
     *                                          unchanged with the translations (e.g. `article-42`)
     * @param string                  $name     human-readable label shown to the project manager
     * @param list<ProjectSegmentDto> $segments the translatable strings of this item; at least one
     * @param list<ContextDto>|null   $context  optional item-level context hints shown to the translator
     * @param string|null             $icon     optional icon identifier displayed in the Parlam UI; not validated
     */
    public function __construct(
        public readonly string $key,
        public readonly string $name,
        public readonly array $segments = [],
        public readonly ?array $context = null,
        public readonly ?string $icon = null,
    ) {
    }

    /**
     * @return array<string, mixed>
     */
    public function jsonSerialize(): array
    {
        return Json::withoutNulls([
            'key' => $this->key,
            'name' => $this->name,
            'context' => $this->context,
            'icon' => $this->icon,
            'segments' => $this->segments,
        ]);
    }
}
