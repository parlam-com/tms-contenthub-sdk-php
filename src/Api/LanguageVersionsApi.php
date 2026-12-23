<?php

declare(strict_types=1);

namespace Parlam\TMS\ContentHub\SDK\Api;

use Parlam\TMS\ContentHub\SDK\Http\Transport;
use Parlam\TMS\ContentHub\SDK\Models\ProjectCommentUpsertDto;
use Parlam\TMS\ContentHub\SDK\Models\ProjectDeliveryErrorDto;
use Parlam\TMS\ContentHub\SDK\ParlamTmsContentHubApiException;
use Psr\Http\Client\ClientExceptionInterface;

/**
 * Lifecycle and delivery of a single language version (one target language of a project). Obtained from
 * {@see \Parlam\TMS\ContentHub\SDK\ParlamTmsContentHubClient::languageVersions()}.
 *
 * All routes live under `public-api/v1/workflows/{workflowId}/projects/{projectNumber}/language-versions/{targetLanguageIsoCode}/`.
 */
final class LanguageVersionsApi
{
    /** @internal */
    public function __construct(private readonly Transport $transport)
    {
    }

    /**
     * Suspends the language version for a target language, pausing it without cancelling the project.
     * Resume it later with {@see resumeLanguageVersion()}.
     *
     * `POST .../language-versions/{target}/suspend` with `{ "comment": "..." }`
     *
     * @param int         $workflowId            the workflow id
     * @param int         $projectNumber         the project number
     * @param string      $targetLanguageIsoCode target language code
     * @param string|null $comment               optional comment forwarded to the project manager
     *
     * @throws \InvalidArgumentException    the language code is empty
     * @throws ParlamTmsContentHubApiException
     * @throws ClientExceptionInterface
     */
    public function suspendLanguageVersion(
        int $workflowId,
        int $projectNumber,
        string $targetLanguageIsoCode,
        ?string $comment = null,
    ): void {
        $this->transport->sendJsonNoContent(
            'POST',
            self::path($workflowId, $projectNumber, $targetLanguageIsoCode, 'suspend'),
            new ProjectCommentUpsertDto($comment ?? ''),
        );
    }

    /**
     * Resumes a language version previously paused with {@see suspendLanguageVersion()}.
     *
     * `POST .../language-versions/{target}/resume` with `{ "comment": "..." }`
     *
     * @param int         $workflowId            the workflow id
     * @param int         $projectNumber         the project number
     * @param string      $targetLanguageIsoCode target language code
     * @param string|null $comment               optional comment forwarded to the project manager
     *
     * @throws \InvalidArgumentException    the language code is empty
     * @throws ParlamTmsContentHubApiException
     * @throws ClientExceptionInterface
     */
    public function resumeLanguageVersion(
        int $workflowId,
        int $projectNumber,
        string $targetLanguageIsoCode,
        ?string $comment = null,
    ): void {
        $this->transport->sendJsonNoContent(
            'POST',
            self::path($workflowId, $projectNumber, $targetLanguageIsoCode, 'resume'),
            new ProjectCommentUpsertDto($comment ?? ''),
        );
    }

    /**
     * Confirms successful delivery of the language version, closing it. Call it after retrieving the
     * translated content with `projects()->getProjectTranslations()`; it triggers any callbacks configured
     * on the project. Only a language version in the Delivery phase can be confirmed (the server has been seen
     * answering a bare 500 otherwise), so wait for it as shown in the README. Afterwards `isDeliveryConfirmed` is
     * true and, once every language version is closed, the project is Completed.
     *
     * `POST .../language-versions/{target}/confirm-delivery` (no body)
     *
     * @param int    $workflowId            the workflow id
     * @param int    $projectNumber         the project number
     * @param string $targetLanguageIsoCode target language code
     *
     * @throws \InvalidArgumentException    the language code is empty
     * @throws ParlamTmsContentHubApiException
     * @throws ClientExceptionInterface
     */
    public function confirmLanguageVersionDelivery(int $workflowId, int $projectNumber, string $targetLanguageIsoCode): void
    {
        $this->transport->sendEmpty(
            'POST',
            self::path($workflowId, $projectNumber, $targetLanguageIsoCode, 'confirm-delivery'),
        );
    }

    /**
     * Reports that your system failed to import or process the delivered content for a target language.
     * The language version must be in the Delivery phase. It stays there, flagged: its state reads `Error`, it is
     * still listed as ready to deliver and the project manager sees the message. It can still be confirmed later,
     * for example after a retry succeeds; the server keeps the error flag, so after confirmation the state may
     * still read `Error` while `isDeliveryConfirmed` is true and the project is Completed.
     *
     * `PUT .../language-versions/{target}/delivery-error` with `{ "message": "...", "stackTrace": "..." }`
     *
     * @param int         $workflowId            the workflow id
     * @param int         $projectNumber         the project number
     * @param string      $targetLanguageIsoCode target language code
     * @param string      $message               human-readable description of the failure
     * @param string|null $stackTrace            optional stack trace to aid diagnosis (omitted when null)
     *
     * @throws \InvalidArgumentException    the language code or the message is empty
     * @throws ParlamTmsContentHubApiException
     * @throws ClientExceptionInterface
     */
    public function reportLanguageVersionDeliveryError(
        int $workflowId,
        int $projectNumber,
        string $targetLanguageIsoCode,
        string $message,
        ?string $stackTrace = null,
    ): void {
        $path = self::path($workflowId, $projectNumber, $targetLanguageIsoCode, 'delivery-error');
        if (trim($message) === '') {
            throw new \InvalidArgumentException('message is required.');
        }

        $this->transport->sendJsonNoContent('PUT', $path, new ProjectDeliveryErrorDto($message, $stackTrace));
    }

    private static function path(int $workflowId, int $projectNumber, string $targetLanguageIsoCode, string $action): string
    {
        if (trim($targetLanguageIsoCode) === '') {
            throw new \InvalidArgumentException('targetLanguageIsoCode is required.');
        }

        return sprintf(
            'workflows/%d/projects/%d/language-versions/%s/%s',
            $workflowId,
            $projectNumber,
            rawurlencode($targetLanguageIsoCode),
            $action,
        );
    }
}
