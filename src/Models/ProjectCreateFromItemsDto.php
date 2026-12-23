<?php

declare(strict_types=1);

namespace Parlam\TMS\ContentHub\SDK\Models;

use Parlam\TMS\ContentHub\SDK\Internal\Json;

/**
 * Request body for creating a translation project from structured content items (segments): CMS
 * key-value pairs, JSON strings or database records rather than document files.
 *
 * The owner is required: give {@see $ownerUsername} (resolved through your profile's user mapping) or
 * {@see $ownerUserId} (accepted only for connectors without a user mapping, such as WPML).
 */
final class ProjectCreateFromItemsDto implements \JsonSerializable
{
    /**
     * @param string                                     $name                   project title shown in the Parlam back-office
     * @param string                                     $sourceLanguageIsoCode  source language code (e.g. `en`)
     * @param list<string>                               $targetLanguageIsoCodes one or more target language codes
     * @param list<ProjectItemDto>                       $items                  the content to translate; at least one item.
     *                                                                           Item and segment keys come back unchanged
     * @param string                                     $ownerUsername          Parlam username of the owner; required unless
     *                                                                           `$ownerUserId` is given
     * @param int|null                                   $ownerUserId            Parlam user id of the owner (connectors without
     *                                                                           a user mapping only)
     * @param string|null                                $description            optional longer description
     * @param int|null                                   $contentTypeId          a content type id from {@see WorkflowDto::$contentTypes}; required unless the
     *                                                                           workflow forces one ({@see WorkflowDto::$forcedContentTypeId})
     * @param int|null                                   $costCenterId           optional cost center id
     * @param string|null                                $translatorNotes        free-text instructions shown to the translator
     * @param string|null                                $externalReferenceId    your correlation key, returned in every listing
     * @param list<ProjectAssignmentInstructionDto>|null $assignmentInstructions optional per-language assignment overrides
     */
    public function __construct(
        public readonly string $name,
        public readonly string $sourceLanguageIsoCode,
        public readonly array $targetLanguageIsoCodes,
        public readonly array $items,
        public readonly string $ownerUsername = '',
        public readonly ?int $ownerUserId = null,
        public readonly ?string $description = null,
        public readonly ?int $contentTypeId = null,
        public readonly ?int $costCenterId = null,
        public readonly ?string $translatorNotes = null,
        public readonly ?string $externalReferenceId = null,
        public readonly ?array $assignmentInstructions = null,
    ) {
    }

    /**
     * @return array<string, mixed>
     */
    public function jsonSerialize(): array
    {
        return Json::withoutNulls([
            'name' => $this->name,
            'description' => $this->description,
            'sourceLanguageIsoCode' => $this->sourceLanguageIsoCode,
            'targetLanguageIsoCodes' => array_values($this->targetLanguageIsoCodes),
            'contentTypeId' => $this->contentTypeId,
            'costCenterId' => $this->costCenterId,
            'translatorNotes' => $this->translatorNotes,
            'items' => array_values($this->items),
            'ownerUsername' => $this->ownerUsername,
            'ownerUserId' => $this->ownerUserId,
            'externalReferenceId' => $this->externalReferenceId,
            'assignmentInstructions' => $this->assignmentInstructions === null
                ? null
                : array_values($this->assignmentInstructions),
        ]);
    }
}
