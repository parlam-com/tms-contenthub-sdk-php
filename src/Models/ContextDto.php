<?php

declare(strict_types=1);

namespace Parlam\TMS\ContentHub\SDK\Models;

use Parlam\TMS\ContentHub\SDK\Internal\Json;
use Parlam\TMS\ContentHub\SDK\Internal\JsonObject;

/**
 * A context hint attached to an item or a segment to help the translator understand its usage. Sent on
 * creation and returned as-is with the translations.
 */
final class ContextDto implements \JsonSerializable
{
    /**
     * @param string      $value  the context text shown to the translator in the Workbench
     * @param string|null $source label identifying the origin of this hint (e.g. `CMS field`); optional
     */
    public function __construct(
        public readonly string $value,
        public readonly ?string $source = null,
    ) {
    }

    /** @internal */
    public static function fromJson(JsonObject $json): self
    {
        return new self($json->string('value'), $json->nullableString('source'));
    }

    /**
     * @return array<string, mixed>
     */
    public function jsonSerialize(): array
    {
        return Json::withoutNulls(['source' => $this->source, 'value' => $this->value]);
    }
}
