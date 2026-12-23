<?php

declare(strict_types=1);

namespace Parlam\TMS\ContentHub\SDK\Models;

use Parlam\TMS\ContentHub\SDK\Internal\Json;

/**
 * Request body for creating a translation project from previously uploaded source files. Construct it with
 * named arguments; only the first five are needed for the smallest valid request (plus an owner).
 *
 * The owner is required: give {@see $ownerUsername} (resolved through your profile's user mapping) or
 * {@see $ownerUserId} (accepted only for connectors without a user mapping, such as WPML).
 */
final class ProjectCreateFromFilesDto implements \JsonSerializable
{
    /**
     * @param string                                     $name                   project title shown in the Parlam back-office
     * @param string                                     $sourceLanguageIsoCode  source language code (e.g. `en`, `en-US`)
     * @param list<string>                               $targetLanguageIsoCodes one or more target language codes
     * @param list<SourceFileDto>                        $sourceFiles            the files to translate; at least one
     * @param string                                     $ownerUsername          Parlam username of the project owner, resolved
     *                                                                           through your profile's user mapping; required
     *                                                                           unless `$ownerUserId` is given
     * @param int|null                                   $ownerUserId            Parlam user id of the owner (connectors without
     *                                                                           a user mapping only); wins over the username
     * @param string|null                                $description            optional longer description
     * @param int|null                                   $contentTypeId          a content type id from {@see WorkflowDto::$contentTypes}; required unless the
     *                                                                           workflow forces one ({@see WorkflowDto::$forcedContentTypeId}),
     *                                                                           otherwise the server answers 400 `backend-error.content-type-required`
     * @param int|null                                   $costCenterId           optional cost center id from {@see WorkflowDto::$costCenters}
     * @param string|null                                $translatorNotes        free-text instructions shown to the translator
     * @param list<ResourceFileDto>                      $resourceFiles          reference files for the translator (not translated)
     * @param list<ResourceUrlDto>                       $resourceUrls           named reference links (stored verbatim, never fetched)
     * @param string|null                                $externalReferenceId    your correlation key, returned in every listing
     * @param list<ProjectAssignmentInstructionDto>|null $assignmentInstructions optional per-language assignment overrides
     */
    public function __construct(
        public readonly string $name,
        public readonly string $sourceLanguageIsoCode,
        public readonly array $targetLanguageIsoCodes,
        public readonly array $sourceFiles,
        public readonly string $ownerUsername = '',
        public readonly ?int $ownerUserId = null,
        public readonly ?string $description = null,
        public readonly ?int $contentTypeId = null,
        public readonly ?int $costCenterId = null,
        public readonly ?string $translatorNotes = null,
        public readonly array $resourceFiles = [],
        public readonly array $resourceUrls = [],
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
            'sourceFiles' => array_values($this->sourceFiles),
            'resourceFiles' => array_values($this->resourceFiles),
            'resourceUrls' => array_values($this->resourceUrls),
            'ownerUsername' => $this->ownerUsername,
            'ownerUserId' => $this->ownerUserId,
            'externalReferenceId' => $this->externalReferenceId,
            'assignmentInstructions' => $this->assignmentInstructions === null
                ? null
                : array_values($this->assignmentInstructions),
        ]);
    }
}
