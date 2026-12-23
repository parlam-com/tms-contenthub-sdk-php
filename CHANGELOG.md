# Changelog

All notable changes to `parlam/tms-contenthub-sdk` are documented here. The project follows
[Semantic Versioning](https://semver.org/).

## [1.0.0] - 2026-12-21

First release: a PHP port of the .NET SDK for the Parlam TMS Content Hub public API.

### Added

- Every public-API refusal code of the server change of 2026-12-13 as a `ParlamTmsContentHubErrorCodes`
  constant: the `backend-error.*` keys now used as codes (`PROJECT_ITEMS_REQUIRED`, `TARGET_LANGUAGES_REQUIRED`,
  `TARGET_LANGUAGE_EQUALS_SOURCE`, `DUPLICATE_TARGET_LANGUAGE`, `LANGUAGE_CODE_REQUIRED`, `UNKNOWN_LANGUAGE_CODE`,
  `CONTENT_TYPE_REQUIRED`, `FILE_FILTER_PROFILE_NOT_FOUND`), the 400 `public-api.*` codes (`PROJECT_NOT_FOUND`,
  `LANGUAGE_VERSION_NOT_FOUND`, `LANGUAGE_VERSION_NOT_IN_DELIVERY`, `TRANSLATED_FILE_NOT_FOUND`,
  `WORKFLOW_NOT_FOUND`, `TEMP_FILE_NOT_FOUND`, `FILTER_KEY_INVALID`, `FILTER_NOT_VALID_FOR_FILE`,
  `COST_CENTER_NOT_AVAILABLE`, `DUPLICATE_ITEM_KEY`, `DUPLICATE_SEGMENT_KEY`, `ITEM_WITHOUT_SEGMENTS`,
  `SEGMENT_KEY_REQUIRED`), the 409 state conflicts (`LANGUAGE_VERSION_IN_TRANSITION`,
  `LANGUAGE_VERSION_INITIALIZATION_FAILED`, `LANGUAGE_VERSION_IN_ERROR`, `LANGUAGE_VERSION_NOT_SUSPENDED`,
  `LANGUAGE_VERSION_STATE_CONFLICT`) and the `TRANSITION_*` values of the in-transition `reason` detail.
- `LANGUAGE_VERSION_ALREADY_COMPLETED` (`public-api.language-version-already-completed`, 409): confirm-delivery
  or delivery-error on a language version that is already Completed (server release 1969; before, these were 409
  `LANGUAGE_VERSION_NOT_IN_DELIVERY`). A repeated confirmation can be treated as done.
- `CONTENT_TYPE_NOT_ALLOWED_IN_WORKFLOW` (`backend-error.content-type-not-allowed-in-workflow`, 400).
- Content corpus round 2 (server release 20261213.3): files-main now has all 49 files (XLIFF 1.2 and MXLIFF
  included); every negative files and items case is asserted on status and `internalCode`; the two accepted
  items edge cases run as projects and are closed. The XLIFF 1.2 stall test and the mixed-item segment-type
  known-bug gate are gone (both fixed).
- `ParlamTmsContentHubApiException::isConflict()` (409: the request is fine, retry later or ask a project manager)
  and `getDetail($key)` (one `key=value` detail, e.g. `reason`).
- A `backend-error.*` key sent by an older server with an empty `internalCode` is taken as the code, so
  `getErrorCode()` gives the same answer with old and new servers.
- `TmsContentHubRefusalsIntegrationTest`: provokes every reachable refusal and asserts status and code; the
  integration suite now closes every project a test leaves open in `tearDown()`, names projects with a unique
  per-run prefix, and ends with `RunLeftoversIntegrationTest`, which fails if a project of the run is still open.

- `ParlamTmsContentHubCredentials`: the Content Hub token (`hub_{zone}_{secret}`) is the whole configuration;
  the address comes from the zone (`ew`). Unknown zones and malformed tokens are refused when the credentials
  are built (`ParlamTmsContentHubTokenException`). `withBaseUrl()` points any well-formed token, whatever its
  zone, at an explicit address.
- `ParlamTmsContentHubClient` over any PSR-18 client, discovered automatically with `php-http/discovery`, and
  `ParlamTmsContentHubClient::withProxy()` for Guzzle 7 or Symfony HttpClient.
- Catalogs: `getWorkflows`, `getSupportedLanguages`, `getFiltersByExtension`, `getTranslators`,
  `getProposedDueDate`, and the endpoints added to the API after the .NET SDK: `getWorkflowLanguages`
  (`GET workflows/{id}/languages`), `resolveWorkflowUser` and `resolveWorkflowUserById`
  (`GET workflows/{id}/users/resolve?username=` / `?userId=`; the id form only for connectors without a user
  mapping, others get `OWNER_USER_ID_NOT_ALLOWED`), `resolveUsers` (`POST users/resolve`) and `getUserQueueScope` (`POST users/queue-scope`),
  with `WorkflowLanguagesDto`, `LanguageDto`, `ResolvedUserDto` and `QueueScopeDto`.
- Constants for the owner checks' `backend-error.*` keys (`OWNER_USERNAME_REQUIRED`, `OWNER_USER_ID_REQUIRED`,
  `WORKFLOW_HAS_NO_FORCED_DEPARTMENT`, `OWNER_NOT_IN_DEPARTMENT`, `WORKFLOW_IS_STOPPED`), on `getErrorCode()`.
- Files: `uploadTempFile` (PSR-7 stream or resource), `uploadTempFileFromBytes`, `uploadTempFileFromPath`.
- Projects: `createProjectFromFiles`, `createProjectFromItems`, `getActiveProjects`,
  `getReadyToDeliverProjects`, `getCompletedProjects`, `getProjectStatus`, `getProjectTranslations`,
  `updateProjectTitle`, `updateProjectDueDate`.
- Language versions: `suspendLanguageVersion`, `resumeLanguageVersion`, `confirmLanguageVersionDelivery`,
  `reportLanguageVersionDeliveryError`.
- `ParlamTmsContentHubApiException` with the HTTP status, the machine-readable code (Hub `error.code` or
  Parlam `internalCode`), the `key=value` details and the raw body; `ParlamTmsContentHubErrorCodes` with the
  seven Hub codes and Parlam's public-API codes.
- "Every content type" integration tests driven by the content corpus shared by the five SDKs
  (`tests/Fixtures/content-corpus`): a files project with 42 formats and an items project, each checked
  exactly against the characterised output and closed; a `known-server-bugs` group, off unless
  `PARLAM_TMS_CONTENTHUB_TEST_KNOWN_BUGS=1`. The integration helpers moved to a shared `IntegrationTestCase`.
- Licensed under the Apache License 2.0 (`LICENSE`, `NOTICE`; `composer.json` declares `Apache-2.0`).
- Readonly models and PHP 8.1 backed enums with the API's numeric wire values. Enum values newer than this
  SDK are kept as raw integers instead of failing the call.

### Changed

- Renamed to Parlam.TMS.ContentHub.SDK (Content Hub is a TMS feature): the Composer package is now
  `parlam/tms-contenthub-sdk` (was `parlam/contenthub-sdk`), the root namespace is now
  `Parlam\TMS\ContentHub\SDK` (was `Parlam\ContentHub\SDK`, same sub-namespaces) and the `User-Agent` is
  `parlam-tms-contenthub-sdk-php/{version}`. Class names carry Tms too: `ParlamContentHub*` is now
  `ParlamTmsContentHub*` (`ParlamTmsContentHubClient`, `ParlamTmsContentHubCredentials`,
  `ParlamTmsContentHubApiException`, `ParlamTmsContentHubTokenException`, `ParlamTmsContentHubErrorCodes`,
  `ParlamTmsContentHubErrorBody`) and `ContentHubZoneMap` / `ContentHubTokens` are now `TmsContentHubZoneMap` /
  `TmsContentHubTokens` (tests likewise: `TmsContentHubIntegrationTest`, `TmsContentHubRefusalsIntegrationTest`,
  `TmsContentHubZoneMapTest`, `TmsContentHubTokensTest`). The integration environment variables are now
  `PARLAM_TMS_CONTENTHUB_*` (was `PARLAM_CONTENTHUB_*`; `.env.local.example`, README, `phpunit.xml.dist` and
  `composer.json` updated). The multipart boundary prefix is `ParlamTmsContentHubSdk` and test temp files are
  named `tms-contenthub-*`. Server host names (`api-rest-contenthub.{zone}.parlam.com`), JSON keys, HTTP headers
  and error-code values are unchanged.

### Differences from the .NET SDK

- `ProjectAggregateStatesDto::BlockedForBalance` (8), which the server sends and the .NET SDK did not have.
- No `callbackUrl` on the creation requests: the server's request DTOs do not have it.
- `HUB_ALREADY_ROUTED`, `HUB_NO_TARGET` and `HUB_UPSTREAM_UNREACHABLE` are named constants.
- Zone hosts are `api-rest-contenthub.{region}.parlam.com`, the deployed REST API connector (the .NET SDK
  used `api-rest-api-contenthub`, which does not exist).
- A language version is ready to retrieve when it is in the Delivery phase and not yet delivery-confirmed (its
  state is `InProgress` then); it reads `Completed` only after confirmation. The .NET docs said "Delivery and
  Completed", which never happens before confirming. The README documents the full lifecycle and the 5-second
  polling pattern.
- `contentTypeId` is documented as required unless the workflow forces one (the server refuses creation with
  `backend-error.content-type-required`).
