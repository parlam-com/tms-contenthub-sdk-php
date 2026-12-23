<?php

declare(strict_types=1);

namespace Parlam\TMS\ContentHub\SDK\Models;

use Parlam\TMS\ContentHub\SDK\Internal\JsonObject;
use Parlam\TMS\ContentHub\SDK\Models\Enumerations\AssignableTranslatorResourceTypesDto;

/**
 * A single assignable resource (human translator, MT/RAG profile, provider connector or group) returned
 * within an {@see AssignableTranslatorResourceTreeDto} by `catalogs()->getTranslators()`.
 */
final class AssignableTranslatorResourceDto
{
    /**
     * @param string                                   $assignableTranslatorResourceId    opaque identifier (e.g. `P-1`,
     *                                                                                    `U-42`); pass it as
     *                                                                                    {@see ProjectAssignmentInstructionDto::$assignableTranslatorResourceId}
     * @param string                                   $assignableTranslatorResourceName  human-readable name
     * @param AssignableTranslatorResourceTypesDto|null $assignableTranslatorResourceType the kind of resource; `null` when
     *                                                                                    the server sent a value newer than
     *                                                                                    this SDK (see the raw value)
     * @param int                                      $assignableTranslatorResourceTypeValue the raw wire value of the kind
     */
    public function __construct(
        public readonly string $assignableTranslatorResourceId,
        public readonly string $assignableTranslatorResourceName,
        public readonly ?AssignableTranslatorResourceTypesDto $assignableTranslatorResourceType,
        public readonly int $assignableTranslatorResourceTypeValue,
    ) {
    }

    /** @internal */
    public static function fromJson(JsonObject $json): self
    {
        $type = $json->int('assignableTranslatorResourceType');

        return new self(
            $json->string('assignableTranslatorResourceId'),
            $json->string('assignableTranslatorResourceName'),
            AssignableTranslatorResourceTypesDto::tryFrom($type),
            $type,
        );
    }
}
