<?php

declare(strict_types=1);

namespace Parlam\TMS\ContentHub\SDK\Api;

use Parlam\TMS\ContentHub\SDK\Http\Transport;
use Parlam\TMS\ContentHub\SDK\Internal\JsonObject;
use Parlam\TMS\ContentHub\SDK\Models\ProjectCreateFromFilesDto;
use Parlam\TMS\ContentHub\SDK\Models\ProjectCreateFromItemsDto;
use Parlam\TMS\ContentHub\SDK\Models\ProjectDueDateUpdateDto;
use Parlam\TMS\ContentHub\SDK\Models\ProjectListItemDto;
use Parlam\TMS\ContentHub\SDK\Models\ProjectStatusDto;
use Parlam\TMS\ContentHub\SDK\Models\ProjectTitleUpdateDto;
use Parlam\TMS\ContentHub\SDK\Models\TranslatedContentDto;
use Parlam\TMS\ContentHub\SDK\ParlamTmsContentHubApiException;
use Psr\Http\Client\ClientExceptionInterface;

/**
 * Project creation, listings, status, translations and edits. Obtained from
 * {@see \Parlam\TMS\ContentHub\SDK\ParlamTmsContentHubClient::projects()}.
 *
 * All routes live under `public-api/v1/workflows/{workflowId}/projects`.
 */
final class ProjectsApi
{
    /** @internal */
    public function __construct(private readonly Transport $transport)
    {
    }

    // Creation -----------------------------------------------------------------------------------------

    /**
     * Creates a translation project from previously uploaded files. Upload each file with
     * `files()->uploadTempFile*()` first and reference the returned id as `tempFileId`. The project is
     * created asynchronously; poll {@see getProjectStatus()} for progress.
     *
     * `POST public-api/v1/workflows/{workflowId}/projects/from-files` (202 `{ "projectNumber": n }`)
     *
     * @param int                       $workflowId the workflow id from `catalogs()->getWorkflows()`
     * @param ProjectCreateFromFilesDto $dto        the creation request
     *
     * @return int the number of the newly created project
     *
     * @throws \InvalidArgumentException    the request is missing something Parlam requires of every project:
     *                                      a positive workflow id, a name, a source language, at least one
     *                                      target language, at least one source file, or an owner. Nothing is
     *                                      sent in that case
     * @throws ParlamTmsContentHubApiException
     * @throws ClientExceptionInterface
     */
    public function createProjectFromFiles(int $workflowId, ProjectCreateFromFilesDto $dto): int
    {
        self::validateCreate(
            $workflowId,
            $dto->name,
            $dto->sourceLanguageIsoCode,
            $dto->targetLanguageIsoCodes,
            $dto->ownerUsername,
            $dto->ownerUserId,
        );
        if ($dto->sourceFiles === []) {
            throw new \InvalidArgumentException(
                'The project needs at least one source file. Upload it with uploadTempFile first.',
            );
        }

        return $this->transport->sendJson(
            'POST',
            sprintf('workflows/%d/projects/from-files', $workflowId),
            $dto,
            self::readProjectNumber(...),
        );
    }

    /**
     * Creates a translation project from structured content items (segments). Use it when the source
     * content is structured (CMS key-value pairs, JSON strings, database records) rather than files. The
     * project is created asynchronously; retrieve results with {@see getProjectTranslations()}.
     *
     * `POST public-api/v1/workflows/{workflowId}/projects/from-items` (202 `{ "projectNumber": n }`)
     *
     * @param int                       $workflowId the workflow id from `catalogs()->getWorkflows()`
     * @param ProjectCreateFromItemsDto $dto        the creation request
     *
     * @return int the number of the newly created project
     *
     * @throws \InvalidArgumentException    the request is missing a positive workflow id, a name, a source
     *                                      language, a target language, an item, or an owner; nothing is sent
     * @throws ParlamTmsContentHubApiException
     * @throws ClientExceptionInterface
     */
    public function createProjectFromItems(int $workflowId, ProjectCreateFromItemsDto $dto): int
    {
        self::validateCreate(
            $workflowId,
            $dto->name,
            $dto->sourceLanguageIsoCode,
            $dto->targetLanguageIsoCodes,
            $dto->ownerUsername,
            $dto->ownerUserId,
        );
        if ($dto->items === []) {
            throw new \InvalidArgumentException('The project needs at least one item to translate.');
        }

        return $this->transport->sendJson(
            'POST',
            sprintf('workflows/%d/projects/from-items', $workflowId),
            $dto,
            self::readProjectNumber(...),
        );
    }

    // Listings -----------------------------------------------------------------------------------------

    /**
     * Lists active (in-progress) projects of a workflow: created and not yet completed or cancelled.
     *
     * `GET public-api/v1/workflows/{workflowId}/projects`
     *
     * @return list<ProjectListItemDto>
     *
     * @throws ParlamTmsContentHubApiException
     * @throws ClientExceptionInterface
     */
    public function getActiveProjects(int $workflowId): array
    {
        return $this->list(sprintf('workflows/%d/projects', $workflowId));
    }

    /**
     * Lists projects that have reached the Delivery phase and are awaiting confirmation. Confirm each
     * language version with `languageVersions()->confirmLanguageVersionDelivery()`.
     *
     * `GET public-api/v1/workflows/{workflowId}/projects/ready-to-deliver`
     *
     * @return list<ProjectListItemDto>
     *
     * @throws ParlamTmsContentHubApiException
     * @throws ClientExceptionInterface
     */
    public function getReadyToDeliverProjects(int $workflowId): array
    {
        return $this->list(sprintf('workflows/%d/projects/ready-to-deliver', $workflowId));
    }

    /**
     * Lists completed projects of a workflow (all language versions confirmed as delivered).
     *
     * `GET public-api/v1/workflows/{workflowId}/projects/completed`
     *
     * @return list<ProjectListItemDto>
     *
     * @throws ParlamTmsContentHubApiException
     * @throws ClientExceptionInterface
     */
    public function getCompletedProjects(int $workflowId): array
    {
        return $this->list(sprintf('workflows/%d/projects/completed', $workflowId));
    }

    // Read ---------------------------------------------------------------------------------------------

    /**
     * Gets the current status of a project and all its language versions. Poll it (every 5 seconds is
     * plenty) to track progress: when a language version reports phase Delivery and is not yet
     * delivery-confirmed, its content is ready to retrieve and confirm. Its state is then InProgress
     * (Error if a delivery error was reported); it turns Completed only once delivery is confirmed.
     *
     * `GET public-api/v1/workflows/{workflowId}/projects/{projectNumber}/status`
     *
     * @throws ParlamTmsContentHubApiException
     * @throws ClientExceptionInterface
     */
    public function getProjectStatus(int $workflowId, int $projectNumber): ProjectStatusDto
    {
        return $this->transport->getJson(
            sprintf('workflows/%d/projects/%d/status', $workflowId, $projectNumber),
            static fn (mixed $json): ProjectStatusDto => ProjectStatusDto::fromJson(JsonObject::from($json)),
        );
    }

    /**
     * Retrieves the translated content for one target language: per-file download URLs (time-limited) for
     * file-based projects, or the submitted structure with translated values for item-based ones.
     *
     * `GET public-api/v1/workflows/{workflowId}/projects/{projectNumber}/language-versions/{target}/translations`
     *
     * @param string $targetLanguageIsoCode target language code (e.g. `es`, `de-DE`)
     *
     * @throws \InvalidArgumentException    the language code is empty
     * @throws ParlamTmsContentHubApiException
     * @throws ClientExceptionInterface
     */
    public function getProjectTranslations(int $workflowId, int $projectNumber, string $targetLanguageIsoCode): TranslatedContentDto
    {
        if (trim($targetLanguageIsoCode) === '') {
            throw new \InvalidArgumentException('targetLanguageIsoCode is required.');
        }

        return $this->transport->getJson(
            sprintf(
                'workflows/%d/projects/%d/language-versions/%s/translations',
                $workflowId,
                $projectNumber,
                rawurlencode($targetLanguageIsoCode),
            ),
            static fn (mixed $json): TranslatedContentDto => TranslatedContentDto::fromJson(JsonObject::from($json)),
        );
    }

    // Edit ---------------------------------------------------------------------------------------------

    /**
     * Updates the project title.
     *
     * `PUT public-api/v1/workflows/{workflowId}/projects/{projectNumber}/title` with `{ "name": "..." }`
     *
     * @throws \InvalidArgumentException    the name is empty
     * @throws ParlamTmsContentHubApiException
     * @throws ClientExceptionInterface
     */
    public function updateProjectTitle(int $workflowId, int $projectNumber, string $name): void
    {
        if (trim($name) === '') {
            throw new \InvalidArgumentException('name is required.');
        }

        $this->transport->sendJsonNoContent(
            'PUT',
            sprintf('workflows/%d/projects/%d/title', $workflowId, $projectNumber),
            new ProjectTitleUpdateDto($name),
        );
    }

    /**
     * Updates the project due date. Use `catalogs()->getProposedDueDate()` for a workflow-calculated estimate.
     *
     * `PUT public-api/v1/workflows/{workflowId}/projects/{projectNumber}/due-date` with `{ "dueDateUtc": "..." }`
     *
     * @param \DateTimeInterface $dueDate the new due date; sent in UTC
     *
     * @throws ParlamTmsContentHubApiException
     * @throws ClientExceptionInterface
     */
    public function updateProjectDueDate(int $workflowId, int $projectNumber, \DateTimeInterface $dueDate): void
    {
        $this->transport->sendJsonNoContent(
            'PUT',
            sprintf('workflows/%d/projects/%d/due-date', $workflowId, $projectNumber),
            new ProjectDueDateUpdateDto($dueDate),
        );
    }

    // Internals ----------------------------------------------------------------------------------------

    /**
     * @return list<ProjectListItemDto>
     */
    private function list(string $path): array
    {
        return $this->transport->getJson(
            $path,
            static fn (mixed $json): array => JsonObject::mapList($json, ProjectListItemDto::fromJson(...)),
        );
    }

    /**
     * What Parlam refuses to create a project without, checked here so the caller is told before the
     * request leaves rather than by a 400 they have to parse.
     *
     * Deliberately only the things that are wrong no matter which server answers. Anything that depends on
     * the tenant (whether the workflow exists, whether the owner is in its department) is the server's to
     * judge. The owner is the one that has caught callers out: it is mandatory, and for the files flow a
     * request that omits it is refused after the files have already been uploaded.
     *
     * @param list<string> $targetLanguageIsoCodes
     */
    private static function validateCreate(
        int $workflowId,
        string $name,
        string $sourceLanguageIsoCode,
        array $targetLanguageIsoCodes,
        string $ownerUsername,
        ?int $ownerUserId,
    ): void {
        if ($workflowId <= 0) {
            throw new \InvalidArgumentException('The workflow id must be the positive id returned by getWorkflows.');
        }
        if (trim($name) === '') {
            throw new \InvalidArgumentException('The project needs a name.');
        }
        if (trim($sourceLanguageIsoCode) === '') {
            throw new \InvalidArgumentException('The project needs a source language ISO code.');
        }
        if ($targetLanguageIsoCodes === []) {
            throw new \InvalidArgumentException('The project needs at least one target language ISO code.');
        }
        foreach ($targetLanguageIsoCodes as $code) {
            if (trim($code) === '') {
                throw new \InvalidArgumentException('A target language ISO code is empty.');
            }
        }

        // Either one, never neither: the id wins when both are sent.
        if (($ownerUserId === null || $ownerUserId <= 0) && trim($ownerUsername) === '') {
            throw new \InvalidArgumentException(
                'The project needs an owner: set ownerUserId to a Parlam user id, or ownerUsername to a username '
                . "your profile's user mapping resolves.",
            );
        }
    }

    private static function readProjectNumber(mixed $json): int
    {
        $number = is_array($json) ? JsonObject::from($json)->nullableInt('projectNumber') : null;
        if ($number === null) {
            throw new \UnexpectedValueException('Server response did not include a projectNumber.');
        }

        return $number;
    }
}
