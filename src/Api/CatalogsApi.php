<?php

declare(strict_types=1);

namespace Parlam\TMS\ContentHub\SDK\Api;

use Parlam\TMS\ContentHub\SDK\Http\Transport;
use Parlam\TMS\ContentHub\SDK\Internal\JsonObject;
use Parlam\TMS\ContentHub\SDK\Models\AssignableTranslatorResourceTreeDto;
use Parlam\TMS\ContentHub\SDK\Models\FileFilterDto;
use Parlam\TMS\ContentHub\SDK\Models\ProposedDueDateDto;
use Parlam\TMS\ContentHub\SDK\Models\QueueScopeDto;
use Parlam\TMS\ContentHub\SDK\Models\ResolvedUserDto;
use Parlam\TMS\ContentHub\SDK\Models\SupportedLanguageDto;
use Parlam\TMS\ContentHub\SDK\Models\WorkflowDto;
use Parlam\TMS\ContentHub\SDK\Models\WorkflowLanguagesDto;
use Parlam\TMS\ContentHub\SDK\ParlamTmsContentHubApiException;
use Psr\Http\Client\ClientExceptionInterface;

/**
 * Catalog operations: what the token can use (workflows, languages, file filters, translators) and a
 * due-date estimate. Obtained from {@see \Parlam\TMS\ContentHub\SDK\ParlamTmsContentHubClient::catalogs()}.
 *
 * Every operation throws {@see ParlamTmsContentHubApiException} for a non-success answer and lets the PSR-18
 * client's {@see ClientExceptionInterface} through for a transport failure (DNS, TLS, timeout).
 */
final class CatalogsApi
{
    /** @internal */
    public function __construct(private readonly Transport $transport)
    {
    }

    /**
     * Lists the workflows your token is authorised for, each with its content types and cost centers inline.
     *
     * `GET public-api/v1/workflows`
     *
     * @return list<WorkflowDto> use a workflow's id in every other call
     *
     * @throws ParlamTmsContentHubApiException
     * @throws ClientExceptionInterface
     */
    public function getWorkflows(): array
    {
        return $this->transport->getJson(
            'workflows',
            static fn (mixed $json): array => JsonObject::mapList($json, WorkflowDto::fromJson(...)),
        );
    }

    /**
     * Lists all language codes supported by the Parlam instance, with their source/target roles.
     *
     * `GET public-api/v1/languages`
     *
     * @return list<SupportedLanguageDto>
     *
     * @throws ParlamTmsContentHubApiException
     * @throws ClientExceptionInterface
     */
    public function getSupportedLanguages(): array
    {
        return $this->transport->getJson(
            'languages',
            static fn (mixed $json): array => JsonObject::mapList($json, SupportedLanguageDto::fromJson(...)),
        );
    }

    /**
     * Lists the source and target languages of a workflow, in the codes your token speaks: when it has a
     * language mapping they are already your external codes, so send them back verbatim when creating a
     * project. Use {@see getSupportedLanguages()} for the instance-wide list in platform codes.
     *
     * `GET public-api/v1/workflows/{workflowId}/languages`
     *
     * @param int $workflowId the workflow id from {@see getWorkflows()}
     *
     * @throws ParlamTmsContentHubApiException 403 {@see \Parlam\TMS\ContentHub\SDK\ParlamTmsContentHubErrorCodes::HUB_WORKFLOW_NOT_AUTHORISED}
     *                                      for a workflow your token is not authorised for
     * @throws ClientExceptionInterface
     */
    public function getWorkflowLanguages(int $workflowId): WorkflowLanguagesDto
    {
        return $this->transport->getJson(
            sprintf('workflows/%d/languages', $workflowId),
            static fn (mixed $json): WorkflowLanguagesDto => WorkflowLanguagesDto::fromJson(JsonObject::from($json)),
        );
    }

    /**
     * Resolves a project owner, named by your own username, before creating anything: the Parlam user a
     * project created through this workflow would be owned by. It runs exactly the checks project creation
     * runs, in the same order, so a success means the same `ownerUsername` will be accepted on creation.
     * The username is matched case-insensitively, translated only through your token's user mapping (no
     * fallback to e-mail matching) and echoed back exactly as sent.
     *
     * `GET public-api/v1/workflows/{workflowId}/users/resolve?username=...`
     *
     * Refusals (400 unless stated):
     * - {@see \Parlam\TMS\ContentHub\SDK\ParlamTmsContentHubErrorCodes::USER_NOT_IN_VOCABULARY} (on `getErrorCode()`):
     *   your user mapping has no entry for the username, or your token has no user mapping at all.
     * - {@see \Parlam\TMS\ContentHub\SDK\ParlamTmsContentHubErrorCodes::WORKFLOW_HAS_NO_FORCED_DEPARTMENT},
     *   {@see \Parlam\TMS\ContentHub\SDK\ParlamTmsContentHubErrorCodes::OWNER_NOT_IN_DEPARTMENT},
     *   {@see \Parlam\TMS\ContentHub\SDK\ParlamTmsContentHubErrorCodes::WORKFLOW_IS_STOPPED} (on `getErrorCode()`
     *   too: the `backend-error.*` key is the code).
     * - 403 {@see \Parlam\TMS\ContentHub\SDK\ParlamTmsContentHubErrorCodes::HUB_WORKFLOW_NOT_AUTHORISED}: a workflow
     *   your token is not authorised for.
     *
     * @param int    $workflowId the workflow id from {@see getWorkflows()}
     * @param string $username   the username in your own system (e.g. `jane.doe@acme.com`), sent exactly as you
     *                           would send `ownerUsername`
     *
     * @throws \InvalidArgumentException    the username is empty (the server would answer
     *                                      {@see \Parlam\TMS\ContentHub\SDK\ParlamTmsContentHubErrorCodes::OWNER_USERNAME_REQUIRED})
     * @throws ParlamTmsContentHubApiException
     * @throws ClientExceptionInterface
     */
    public function resolveWorkflowUser(int $workflowId, string $username): ResolvedUserDto
    {
        if (trim($username) === '') {
            throw new \InvalidArgumentException('username is required.');
        }

        return $this->resolve($workflowId, ['username' => $username]);
    }

    /**
     * Resolves a project owner named by Parlam user id: the counterpart of {@see resolveWorkflowUser()} for a
     * token whose connector has no user mapping (WPML). No user mapping is read and the only remaining check
     * is the department one, so a success means the same `ownerUserId` will be accepted on creation. The
     * answer's `username` is empty, because nothing of yours was matched.
     *
     * `GET public-api/v1/workflows/{workflowId}/users/resolve?userId=...`
     *
     * Refusals (400 unless stated):
     * - {@see \Parlam\TMS\ContentHub\SDK\ParlamTmsContentHubErrorCodes::OWNER_USER_ID_NOT_ALLOWED} (on
     *   `getErrorCode()`): your token's connector uses a user mapping (every connector but WPML, including
     *   the REST API one), so it must call {@see resolveWorkflowUser()} with a username.
     * - {@see \Parlam\TMS\ContentHub\SDK\ParlamTmsContentHubErrorCodes::OWNER_USER_ID_REQUIRED},
     *   {@see \Parlam\TMS\ContentHub\SDK\ParlamTmsContentHubErrorCodes::WORKFLOW_HAS_NO_FORCED_DEPARTMENT},
     *   {@see \Parlam\TMS\ContentHub\SDK\ParlamTmsContentHubErrorCodes::OWNER_NOT_IN_DEPARTMENT},
     *   {@see \Parlam\TMS\ContentHub\SDK\ParlamTmsContentHubErrorCodes::WORKFLOW_IS_STOPPED} (on `getErrorCode()`).
     * - 403 {@see \Parlam\TMS\ContentHub\SDK\ParlamTmsContentHubErrorCodes::HUB_WORKFLOW_NOT_AUTHORISED}.
     *
     * @param int $workflowId the workflow id from {@see getWorkflows()}
     * @param int $userId     the Parlam user id of the owner; a non-positive id is sent and refused by the
     *                        server with `OWNER_USER_ID_REQUIRED`
     *
     * @throws ParlamTmsContentHubApiException
     * @throws ClientExceptionInterface
     */
    public function resolveWorkflowUserById(int $workflowId, int $userId): ResolvedUserDto
    {
        return $this->resolve($workflowId, ['userId' => $userId]);
    }

    /**
     * @param array<string, string|int> $query
     */
    private function resolve(int $workflowId, array $query): ResolvedUserDto
    {
        return $this->transport->getJson(
            sprintf('workflows/%d/users/resolve?%s', $workflowId, http_build_query($query, '', '&', PHP_QUERY_RFC3986)),
            static fn (mixed $json): ResolvedUserDto => ResolvedUserDto::fromJson(JsonObject::from($json)),
        );
    }

    /**
     * Looks up several of your usernames in your token's user mapping at once, for display. Not an owner
     * check: it is not tied to a workflow and checks no department (use {@see resolveWorkflowUser()} for
     * that). A username the mapping does not define is left out of the answer rather than refused, and the
     * answer is empty when your token has no user mapping. Usernames are matched case-insensitively and echoed
     * as sent; duplicates (ignoring case) and blank ones are dropped by the server.
     *
     * `POST public-api/v1/users/resolve` with `{ "usernames": [...] }`
     *
     * @param list<string> $usernames the usernames in your own system; an empty list returns `[]` without
     *                                calling the API
     *
     * @return list<ResolvedUserDto> one entry per mapped username
     *
     * @throws ParlamTmsContentHubApiException
     * @throws ClientExceptionInterface
     */
    public function resolveUsers(array $usernames): array
    {
        if ($usernames === []) {
            return [];
        }

        return $this->transport->sendJson(
            'POST',
            'users/resolve',
            ['usernames' => array_values($usernames)],
            static fn (mixed $json): array => JsonObject::mapList($json, ResolvedUserDto::fromJson(...)),
        );
    }

    /**
     * Finds out which projects a user of your system may see beyond their own, to build a project list
     * consistent with Parlam's: an Owner or Admin of the Parlam account sees every project, and a project
     * manager sees every project of the workflows whose department they manage. The username is translated as
     * a project owner is, through your token's user mapping only; one that cannot be translated (including
     * any username when your token has no user mapping, or a blank one) is not an error: the answer is "not
     * an admin, no workflows".
     *
     * `POST public-api/v1/users/queue-scope` with `{ "username": "..." }`
     *
     * @param string $username the username in your own system
     *
     * @throws ParlamTmsContentHubApiException
     * @throws ClientExceptionInterface
     */
    public function getUserQueueScope(string $username): QueueScopeDto
    {
        return $this->transport->sendJson(
            'POST',
            'users/queue-scope',
            ['username' => $username],
            static fn (mixed $json): QueueScopeDto => QueueScopeDto::fromJson(JsonObject::from($json)),
        );
    }

    /**
     * Lists the filters available for a file extension. The first entry is the platform default. Pass a
     * returned key as {@see \Parlam\TMS\ContentHub\SDK\Models\SourceFileDto::$filterKey}, or leave it null to
     * use the default.
     *
     * `GET public-api/v1/file-filters/{extension}`
     *
     * @param string $extension the extension, with or without the leading dot (`docx` or `.docx`)
     *
     * @return list<FileFilterDto>
     *
     * @throws \InvalidArgumentException    the extension is empty
     * @throws ParlamTmsContentHubApiException
     * @throws ClientExceptionInterface
     */
    public function getFiltersByExtension(string $extension): array
    {
        if (trim($extension) === '') {
            throw new \InvalidArgumentException('extension is required.');
        }

        return $this->transport->getJson(
            'file-filters/' . rawurlencode(ltrim($extension, '.')),
            static fn (mixed $json): array => JsonObject::mapList($json, FileFilterDto::fromJson(...)),
        );
    }

    /**
     * Lists translator resources available for a workflow and language pair. Use a node's id as
     * {@see \Parlam\TMS\ContentHub\SDK\Models\ProjectAssignmentInstructionDto::$assignableTranslatorResourceId}
     * to override assignment. Pass the same source language you will submit when creating the project.
     *
     * `GET public-api/v1/workflows/{workflowId}/language-pairs/{source}/{target}/translators`
     *
     * @param int    $workflowId            the workflow id from {@see getWorkflows()}
     * @param string $sourceLanguageIsoCode source language code (e.g. `en`, `en-US`)
     * @param string $targetLanguageIsoCode target language code (e.g. `es`, `de-DE`)
     *
     * @throws \InvalidArgumentException    a language code is empty
     * @throws ParlamTmsContentHubApiException
     * @throws ClientExceptionInterface
     */
    public function getTranslators(
        int $workflowId,
        string $sourceLanguageIsoCode,
        string $targetLanguageIsoCode,
    ): AssignableTranslatorResourceTreeDto {
        if (trim($sourceLanguageIsoCode) === '') {
            throw new \InvalidArgumentException('sourceLanguageIsoCode is required.');
        }
        if (trim($targetLanguageIsoCode) === '') {
            throw new \InvalidArgumentException('targetLanguageIsoCode is required.');
        }

        return $this->transport->getJson(
            sprintf(
                'workflows/%d/language-pairs/%s/%s/translators',
                $workflowId,
                rawurlencode($sourceLanguageIsoCode),
                rawurlencode($targetLanguageIsoCode),
            ),
            static fn (mixed $json): AssignableTranslatorResourceTreeDto => AssignableTranslatorResourceTreeDto::fromJson(JsonObject::from($json)),
        );
    }

    /**
     * Gets a workflow-calculated due-date estimate for a new project.
     *
     * `GET public-api/v1/workflows/{workflowId}/proposed-due-date`
     *
     * @param int $workflowId the workflow id from {@see getWorkflows()}
     *
     * @throws ParlamTmsContentHubApiException
     * @throws ClientExceptionInterface
     */
    public function getProposedDueDate(int $workflowId): ProposedDueDateDto
    {
        return $this->transport->getJson(
            sprintf('workflows/%d/proposed-due-date', $workflowId),
            static fn (mixed $json): ProposedDueDateDto => ProposedDueDateDto::fromJson(JsonObject::from($json)),
        );
    }
}
