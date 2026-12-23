<?php

declare(strict_types=1);

namespace Parlam\TMS\ContentHub\SDK\Models;

/**
 * A named reference link attached to a project alongside the resource files. Stored verbatim by Parlam;
 * never fetched.
 */
final class ResourceUrlDto implements \JsonSerializable
{
    /**
     * @param string $name human-readable label shown for the link (e.g. `Brand style guide`)
     * @param string $url  the link target (absolute URL)
     */
    public function __construct(
        public readonly string $name,
        public readonly string $url,
    ) {
    }

    /**
     * @return array<string, mixed>
     */
    public function jsonSerialize(): array
    {
        return ['name' => $this->name, 'url' => $this->url];
    }
}
