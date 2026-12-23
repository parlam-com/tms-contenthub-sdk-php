<?php

declare(strict_types=1);

namespace Parlam\TMS\ContentHub\SDK\Models;

use Parlam\TMS\ContentHub\SDK\Internal\JsonObject;
use Parlam\TMS\ContentHub\SDK\Models\Enumerations\CreationModesDto;

/**
 * Translated content for a project and one target language. Exactly one of {@see $files} or
 * {@see $items} is populated, depending on how the project was created.
 */
final class TranslatedContentDto
{
    /**
     * @param int                           $projectNumber     public project number
     * @param CreationModesDto|null         $creationMode      how the project was created (`null` when newer
     *                                                         than this SDK)
     * @param int                           $creationModeValue the raw wire value of the creation mode
     * @param list<TranslatedFileDto>|null  $files             translated files, for file-based projects; the
     *                                                         download URLs are time-limited
     * @param list<TranslatedItemDto>|null  $items             translated items, for item-based projects
     */
    public function __construct(
        public readonly int $projectNumber,
        public readonly ?CreationModesDto $creationMode,
        public readonly int $creationModeValue,
        public readonly ?array $files = null,
        public readonly ?array $items = null,
    ) {
    }

    /** @internal */
    public static function fromJson(JsonObject $json): self
    {
        $mode = $json->int('creationMode');

        return new self(
            $json->int('projectNumber'),
            CreationModesDto::tryFrom($mode),
            $mode,
            $json->nullableList('files', TranslatedFileDto::fromJson(...)),
            $json->nullableList('items', TranslatedItemDto::fromJson(...)),
        );
    }
}
