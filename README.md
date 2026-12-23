# Parlam TMS Content Hub SDK for PHP

`parlam/tms-contenthub-sdk` is the PHP client for the **Parlam TMS Content Hub public API**. Use it to send
content to Parlam for translation and to collect the translations: upload files or structured items,
create projects, follow their progress, download the results and confirm delivery.

- One setting: your **Content Hub token**. The address to call is derived from the token.
- PHP 8.1 or later. Works in WordPress (including WPML sites), Drupal, Laravel, Symfony or plain PHP.
- Uses any PSR-18 HTTP client (Guzzle, Symfony HttpClient, ...), found automatically.
- Typed, readonly models and PHP enums; every operation documented for your IDE and for PHPStan.

It is a port of the Parlam TMS Content Hub .NET SDK, with the same operations, models, error codes and rules.

## Contents

- [Installation](#installation)
- [Quick start](#quick-start)
- [Authentication](#authentication)
- [Catalogs](#catalogs)
- [Files](#files)
- [Projects](#projects)
- [Language versions](#language-versions)
- [Project lifecycle](#project-lifecycle)
- [Models and enums](#models-and-enums)
- [Error handling](#error-handling)
- [HTTP client and proxy](#http-client-and-proxy)
- [WordPress and Drupal](#wordpress-and-drupal)
- [Versioning](#versioning)
- [Licence](#licence)

## Installation

```bash
composer require parlam/tms-contenthub-sdk
```

The SDK needs a PSR-18 HTTP client and PSR-17 factories. If your project has none yet, install Guzzle:

```bash
composer require guzzlehttp/guzzle
```

(Symfony HttpClient with `nyholm/psr7`, or any other PSR-18 implementation, works as well.)

## Quick start

```php
use Parlam\TMS\ContentHub\SDK\Models\ProjectCreateFromItemsDto;
use Parlam\TMS\ContentHub\SDK\Models\ProjectItemDto;
use Parlam\TMS\ContentHub\SDK\Models\ProjectSegmentDto;
use Parlam\TMS\ContentHub\SDK\ParlamTmsContentHubClient;
use Parlam\TMS\ContentHub\SDK\ParlamTmsContentHubCredentials;

$client = new ParlamTmsContentHubClient(new ParlamTmsContentHubCredentials(getenv('PARLAM_TMS_CONTENTHUB_TOKEN')));

// 1. Pick a workflow your token is authorised for.
$workflow = $client->catalogs()->getWorkflows()[0];

// 2. Send content.
$projectNumber = $client->projects()->createProjectFromItems($workflow->id, new ProjectCreateFromItemsDto(
    name: 'Homepage',
    sourceLanguageIsoCode: 'en',
    targetLanguageIsoCodes: ['es'],
    items: [
        new ProjectItemDto('home', 'Homepage', [
            new ProjectSegmentDto('title', 'Welcome'),
        ]),
    ],
    ownerUsername: 'jdoe',
    // Required unless the workflow forces a content type.
    contentTypeId: $workflow->forcedContentTypeId ?? $workflow->contentTypes[0]->id,
));

// 3. Later (e.g. from a scheduled job): collect what is ready and confirm it.
$status = $client->projects()->getProjectStatus($workflow->id, $projectNumber);
foreach ($status->languageVersions as $version) {
    if ($version->phase === LanguageVersionPhasesDto::Delivery && !$version->isDeliveryConfirmed) {
        $content = $client->projects()->getProjectTranslations($workflow->id, $projectNumber, $version->targetLanguageIsoCode);
        // ... store $content->items ...
        $client->languageVersions()->confirmLanguageVersionDelivery($workflow->id, $projectNumber, $version->targetLanguageIsoCode);
    }
}
```

(`LanguageVersionPhasesDto` lives in `Parlam\TMS\ContentHub\SDK\Models\Enumerations`.) The full recommended flow,
with polling, is in [Project lifecycle](#project-lifecycle).

Create one client and reuse it for the lifetime of the request or process.

## Authentication

### The token

Parlam issues a **Content Hub token** for your Content Hub profile. It looks like

```
hub_{zone}_{secret}
```

and it is the only credential: the SDK sends it on every request as `Authorization: Bearer hub_...` and
nothing else. Keep it secret: read it from an environment variable or your platform's secret storage, never
commit it. Surrounding whitespace (for example a trailing newline copied from an e-mail) is trimmed.

### Zones, and why there is no base URL setting

The `{zone}` part of the token names the Parlam deployment that issued it. The SDK reads the zone, and only
the zone, to decide where to send the request:

| Zone | Content Hub address                         |
|------|---------------------------------------------|
| `ew` | `https://api-rest-contenthub.eu.parlam.com` |

Because the token already says where it belongs, asking for a URL as well would only add a way to get it
wrong (a token from one zone pointed at another authenticates nowhere, and the error blames the token). So
there is no URL to configure.

A token that is not shaped like a Content Hub token, or whose zone is not in the table, is refused **when
the credentials are built**, before anything is sent, with a `ParlamTmsContentHubTokenException` that names the
zone and lists the known ones. There is no fallback and no guessed address: `us` is a valid zone name but is
not deployed yet, so `hub_us_` tokens are refused until a release of this SDK adds it.

```php
use Parlam\TMS\ContentHub\SDK\ParlamTmsContentHubTokenException;

try {
    $credentials = new ParlamTmsContentHubCredentials($token);
} catch (ParlamTmsContentHubTokenException $e) {
    // $e->getZone() is the zone read from the token ('' when the token is malformed)
}

$credentials->getZone();     // 'ew'
$credentials->getBaseUrl();  // 'https://api-rest-contenthub.eu.parlam.com/'
```

### Base URL override

For a test double, a proxy or a zone newer than your SDK version, `withBaseUrl()` sends the requests
elsewhere. The token must still be a well-formed Content Hub token, but its zone is not looked up: a token
whose zone is not in the table above is accepted here.

```php
$credentials = ParlamTmsContentHubCredentials::withBaseUrl($token, 'https://hub.example.test');
$credentials->wasBaseUrlOverridden(); // true
```

## Catalogs

`$client->catalogs()` tells you what your token can use.

```php
// Workflows the token is authorised for, with their content types and cost centers.
foreach ($client->catalogs()->getWorkflows() as $workflow) {
    echo $workflow->id, ' ', $workflow->name, PHP_EOL;
    foreach ($workflow->contentTypes as $type) { /* $type->id, $type->name */ }
    foreach ($workflow->costCenters as $center) { /* $center->id, $center->name */ }
    // $workflow->forcedContentTypeId: set when the workflow imposes one content type
}

// Every language of the Parlam instance, with its source/target roles.
foreach ($client->catalogs()->getSupportedLanguages() as $language) {
    // $language->isoCode, $language->isSource, $language->isTarget
}

// File filters for an extension (with or without the dot). The first is the platform default.
$filters = $client->catalogs()->getFiltersByExtension('docx');
// $filters[0]->key -> SourceFileDto::$filterKey, $filters[0]->label for display

// Translator resources for a workflow and language pair, grouped by kind.
$tree = $client->catalogs()->getTranslators($workflowId, 'en', 'es');
// $tree->providers, ->mtProfiles, ->ragProfiles, ->users, ->groups, ->smartAssignments
// each node: ->assignableTranslatorResourceId (e.g. 'U-42'), ->assignableTranslatorResourceName,
//            ->assignableTranslatorResourceType (AssignableTranslatorResourceTypesDto)
// $tree->workflowDefaultSettingsEnabled

// A workflow-calculated due date estimate (UTC).
$due = $client->catalogs()->getProposedDueDate($workflowId)->proposedDueDateUtc; // DateTimeImmutable

// A workflow's source and target languages, in the codes your token speaks (already your own codes when
// the token has a language mapping): send them back verbatim when creating a project.
$languages = $client->catalogs()->getWorkflowLanguages($workflowId);
foreach ($languages->sources as $language) { /* $language->isoCode, $language->name ('English') */ }
foreach ($languages->targets as $language) { /* ... */ }
```

### Users

Before creating a project, check its owner. `resolveWorkflowUser` runs exactly the checks project creation
runs, in the same order, so a success means the same `ownerUsername` will be accepted:

```php
use Parlam\TMS\ContentHub\SDK\ParlamTmsContentHubApiException;
use Parlam\TMS\ContentHub\SDK\ParlamTmsContentHubErrorBody;
use Parlam\TMS\ContentHub\SDK\ParlamTmsContentHubErrorCodes;

try {
    $owner = $client->catalogs()->resolveWorkflowUser($workflowId, 'jane.doe@acme.com');
    // $owner->userId (Parlam id), $owner->fullName ('Jane Doe'), $owner->username (echoed as sent)
} catch (ParlamTmsContentHubApiException $e) {
    if ($e->getErrorCode() === ParlamTmsContentHubErrorCodes::USER_NOT_IN_VOCABULARY) {
        // not in your token's user mapping (or the token has no user mapping)
    }
    // Department and workflow checks come as a translatable key in the body's message instead:
    $key = ParlamTmsContentHubErrorBody::parse($e->getResponseBody())->message;
    // e.g. ParlamTmsContentHubErrorCodes::OWNER_NOT_IN_DEPARTMENT
}

// Connectors without a user mapping (WPML) name the owner by Parlam user id instead:
$owner = $client->catalogs()->resolveWorkflowUserById($workflowId, 24); // $owner->username is ''
```

Usernames are matched case-insensitively and translated only through your token's user mapping; there is no
fallback to e-mail matching. `resolveWorkflowUserById` is only for connectors without a user mapping: any
other token, including a REST API one, gets 400 `OWNER_USER_ID_NOT_ALLOWED`.

Every refusal comes on `getErrorCode()`: `USER_NOT_IN_VOCABULARY`, `OWNER_USER_ID_NOT_ALLOWED`,
`OWNER_USERNAME_REQUIRED`, `OWNER_USER_ID_REQUIRED`, `WORKFLOW_HAS_NO_FORCED_DEPARTMENT`, `OWNER_NOT_IN_DEPARTMENT`
and `WORKFLOW_IS_STOPPED` (see [Error handling](#error-handling)).

For display, look several usernames up at once. This is not an owner check (no workflow, no department): a
username the mapping does not define is simply left out, and the answer is empty when your token has no user
mapping.

```php
$users = $client->catalogs()->resolveUsers(['jane.doe@acme.com', 'unknown@acme.com']);
// [ResolvedUserDto(userId: 7, fullName: 'Jane Doe', username: 'jane.doe@acme.com')]
```

To build a project list consistent with Parlam's own, ask which projects a user sees beyond their own:

```php
$scope = $client->catalogs()->getUserQueueScope('jane.doe@acme.com');
// $scope->isAccountAdmin: Owner or Admin of the Parlam account, sees every project
// $scope->pmWorkflowIds:  workflows whose every project they see (all authorised ones for an admin)
// A username that cannot be translated is not an error: false and [].
```

## Files

`$client->files()` uploads source and reference files to temporary storage. Each upload returns a
`StoredFileDto` whose `id` you reference when creating a project. Temporary files expire after 24 hours if
no project uses them.

```php
// From a path on disk (its base name is used as the file name).
$file = $client->files()->uploadTempFileFromPath('/path/to/press-release.docx');

// From bytes in memory.
$file = $client->files()->uploadTempFileFromBytes($xliff, 'article-42.xlf', 'application/xliff+xml');

// From a PSR-7 stream or a stream resource (read from its current position, not closed).
$handle = fopen('php://temp', 'w+b');
// ...
$file = $client->files()->uploadTempFile($handle, 'export.json', 'application/json');

$file->id;         // pass as SourceFileDto::$tempFileId / ResourceFileDto::$tempFileId
$file->fileName;   // also: fileGuid, domain, contentType, extension, url, thumbnailUrl, length
```

The content type defaults to `application/octet-stream`. Large files are streamed through a temporary
stream, so they do not have to fit in memory twice.

## Projects

`$client->projects()` creates, lists, reads and edits projects. Projects are identified by the **project
number** shown in the Parlam back-office, always together with the workflow id.

### Create from files

```php
use Parlam\TMS\ContentHub\SDK\Models\AssignableTranslatorResources;
use Parlam\TMS\ContentHub\SDK\Models\ProjectAssignmentInstructionDto;
use Parlam\TMS\ContentHub\SDK\Models\ProjectCreateFromFilesDto;
use Parlam\TMS\ContentHub\SDK\Models\ResourceFileDto;
use Parlam\TMS\ContentHub\SDK\Models\ResourceUrlDto;
use Parlam\TMS\ContentHub\SDK\Models\SourceFileDto;

$source = $client->files()->uploadTempFileFromPath('/path/to/press-release.docx');
$glossary = $client->files()->uploadTempFileFromPath('/path/to/glossary.xlsx');

$projectNumber = $client->projects()->createProjectFromFiles($workflowId, new ProjectCreateFromFilesDto(
    name: 'Press release',
    sourceLanguageIsoCode: 'en',
    targetLanguageIsoCodes: ['es', 'fr'],
    sourceFiles: [new SourceFileDto($source->id, 'press-release.docx')],      // optional 3rd arg: filter key
    ownerUsername: 'jdoe',
    contentTypeId: 3,                                                           // see "Content type" below
    // Everything below is optional.
    description: 'Spring campaign',
    costCenterId: 8,
    translatorNotes: 'Formal tone.',
    resourceFiles: [new ResourceFileDto($glossary->id, 'glossary.xlsx')],      // for reference, not translated
    resourceUrls: [new ResourceUrlDto('Style guide', 'https://example.com/style')],
    externalReferenceId: 'PR-001',                                              // your own key, echoed in listings
    assignmentInstructions: [
        new ProjectAssignmentInstructionDto('es', 'U-42'),                                        // a resource from getTranslators()
        new ProjectAssignmentInstructionDto('fr', AssignableTranslatorResources::WORKFLOW_DEFAULT), // the workflow decides
        // new ProjectAssignmentInstructionDto('de', null)  -> do not assign
    ],
));
```

### Create from items

For structured content (CMS fields, JSON strings, database records). Item and segment keys come back
unchanged with the translations, so you can match them to your records.

```php
use Parlam\TMS\ContentHub\SDK\Models\ContextDto;
use Parlam\TMS\ContentHub\SDK\Models\Enumerations\SegmentTypesDto;
use Parlam\TMS\ContentHub\SDK\Models\ProjectCreateFromItemsDto;
use Parlam\TMS\ContentHub\SDK\Models\ProjectItemDto;
use Parlam\TMS\ContentHub\SDK\Models\ProjectSegmentDto;

$projectNumber = $client->projects()->createProjectFromItems($workflowId, new ProjectCreateFromItemsDto(
    name: 'Product catalogue',
    sourceLanguageIsoCode: 'en',
    targetLanguageIsoCodes: ['es'],
    items: [
        new ProjectItemDto(
            key: 'product-SKU-001',
            name: 'Trail shoe',
            segments: [
                new ProjectSegmentDto('title', 'Trail shoe'),
                new ProjectSegmentDto('description', '<p>Light and <b>waterproof</b>.</p>', SegmentTypesDto::Html,
                    [new ContextDto('Product page body', 'CMS field')]),
            ],
            context: [new ContextDto('Online shop')],
            icon: 'product_info',
        ),
    ],
    ownerUsername: 'jdoe',
    contentTypeId: 3,                       // see "Content type" below
));
```

**Owner.** Every project needs an owner: `ownerUsername` (resolved through your profile's user mapping)
or `ownerUserId` (a Parlam user id; accepted only for connectors without a user mapping, such as WPML).

**Content type.** Unless the workflow forces one (`$workflow->forcedContentTypeId` is set), send a
`contentTypeId` taken from `$workflow->contentTypes`. Without it the server answers
`400 Bad Request` with the message `backend-error.content-type-required`. A forced workflow applies its
content type by itself; sending a different one is refused.

**Checked before sending.** Both creation methods throw `InvalidArgumentException` without sending anything
when the request lacks a positive workflow id, a name, a source language, a (non-blank) target language, a
source file or item, or an owner. Everything that depends on your account (does the workflow exist, is the
language allowed, is the owner in the department) is checked by the server.

Projects are created asynchronously: the call returns the project number straight away.

### List

```php
$client->projects()->getActiveProjects($workflowId);         // created, not completed or cancelled
$client->projects()->getReadyToDeliverProjects($workflowId); // reached Delivery, awaiting confirmation
$client->projects()->getCompletedProjects($workflowId);      // every language confirmed

// each ProjectListItemDto: projectNumber, name, state (ProjectAggregateStatesDto), externalReferenceId, createdAtUtc
```

### Status and translations

```php
$status = $client->projects()->getProjectStatus($workflowId, $projectNumber);
// $status->projectNumber, ->projectName, ->state (ProjectAggregateStatesDto)
foreach ($status->languageVersions as $version) {
    // ->sourceLanguageIsoCode, ->targetLanguageIsoCode, ->phase, ->state, ->isDeliveryConfirmed
}
```

The project state stays `Execution` for the whole working life of a project and turns `Completed` once every
language is confirmed. What tells you a language is ready is its language version:
`phase === LanguageVersionPhasesDto::Delivery` and `isDeliveryConfirmed === false`. While it waits for you its
state is `InProgress` (`Error` if you reported a delivery error); it becomes `Completed` when you confirm it.
A project is created asynchronously, so its status may list no language versions for the first seconds.

```php
$content = $client->projects()->getProjectTranslations($workflowId, $projectNumber, 'es');

if ($content->creationMode === CreationModesDto::Files) {
    foreach ($content->files as $file) {
        // $file->filename, $file->downloadUrl (time-limited: download it promptly)
    }
} else {
    foreach ($content->items as $item) {
        foreach ($item->segments as $segment) {
            // $item->key, $segment->key, $segment->value (translated), $segment->type
        }
    }
}
```

### Edit

```php
$client->projects()->updateProjectTitle($workflowId, $projectNumber, 'Press release (final)');
$client->projects()->updateProjectDueDate($workflowId, $projectNumber, new DateTimeImmutable('+10 days'));
```

Due dates are sent in UTC; any `DateTimeInterface` is accepted and is not modified.

## Language versions

A language version is one target language of a project. `$client->languageVersions()`:

```php
// Pause one language without cancelling the project, and resume it. The comment is optional.
$client->languageVersions()->suspendLanguageVersion($workflowId, $projectNumber, 'es', 'Source being corrected');
$client->languageVersions()->resumeLanguageVersion($workflowId, $projectNumber, 'es', 'Source fixed');

// After importing the translations: close the language version (fires the project's callbacks).
$client->languageVersions()->confirmLanguageVersionDelivery($workflowId, $projectNumber, 'es');

// If your system could not import them: the project manager is notified. The stack trace is optional.
$client->languageVersions()->reportLanguageVersionDeliveryError(
    $workflowId, $projectNumber, 'es', 'XLIFF rejected: unexpected tag at line 42', $exception->getTraceAsString(),
);
```

Confirm and report a delivery error only for a language version in the Delivery phase: before it they are
refused with 409 `LANGUAGE_VERSION_NOT_IN_DELIVERY`. Once it is Completed, both are refused with 409
`LANGUAGE_VERSION_ALREADY_COMPLETED`; a repeated confirmation (for example a retry after a lost response) can be
treated as done. Suspend and resume
are refused with 409 `LANGUAGE_VERSION_IN_TRANSITION` while Parlam is still processing the language version
(right after creation, during machine translation, ...): retry them once the status has settled (see
[Error handling](#error-handling)). Resuming one that is not suspended is 409 `LANGUAGE_VERSION_NOT_SUSPENDED`.

Until Parlam has created the language version (right after creation), every action on it (suspend, resume,
confirm, delivery-error) is 409 `LANGUAGE_VERSION_IN_TRANSITION` with `reason` `NotCreatedYet` (or
`LANGUAGE_VERSION_INITIALIZATION_FAILED` if the project failed to initialise), and reading its translations is
400 `LANGUAGE_VERSION_NOT_IN_DELIVERY`.

A reported delivery error does not close anything: the language version stays in Delivery, reads `Error`, is
still listed as ready to deliver, and can be confirmed later (for example once a retry succeeds); confirming
clears the error. `isDeliveryConfirmed` is then `true` and the project is `Completed`.

Right after creation, `getProjectStatus` already lists every requested language version (phase Creation, state
Initialized) before Parlam has created it; if the project fails to initialise, its state becomes `Error`.

## Project lifecycle

The recommended way to drive a project from creation to closure:

1. **Create** it (from items or files) with an `externalReferenceId` of your own, and store the returned
   project number next to your content.
2. **Poll** `getProjectStatus` **every 5 seconds** (or from a scheduled job, less often) until the language
   version reaches the Delivery phase. Stop if it goes to `Error`. Do not poll faster: nothing moves that quickly.
3. **Download** the translations with `getProjectTranslations` (for files, fetch each `downloadUrl` promptly:
   it expires) and import them.
4. **Confirm** each language version with `confirmLanguageVersionDelivery`, or report a delivery error if the
   import failed and confirm after a successful retry.
5. The language version is now `Completed` and `isDeliveryConfirmed`; when every language is confirmed the
   project is `Completed`, appears in `getCompletedProjects` and no longer in `getReadyToDeliverProjects`.

```php
use Parlam\TMS\ContentHub\SDK\Models\Enumerations\LanguageVersionPhasesDto;
use Parlam\TMS\ContentHub\SDK\Models\Enumerations\LanguageVersionStatesDto;
use Parlam\TMS\ContentHub\SDK\Models\LanguageVersionStatusDto;
use Parlam\TMS\ContentHub\SDK\ParlamTmsContentHubClient;

function waitForDelivery(
    ParlamTmsContentHubClient $client,
    int $workflowId,
    int $projectNumber,
    string $targetLanguage,
    int $timeoutSeconds = 600,
): LanguageVersionStatusDto {
    $deadline = time() + $timeoutSeconds;
    while (true) {
        $status = $client->projects()->getProjectStatus($workflowId, $projectNumber);
        foreach ($status->languageVersions as $version) {
            if (strcasecmp($version->targetLanguageIsoCode, $targetLanguage) !== 0) {
                continue;
            }
            if ($version->state === LanguageVersionStatesDto::Error && $version->phase !== LanguageVersionPhasesDto::Delivery) {
                throw new RuntimeException("Project $projectNumber/$targetLanguage failed in phase {$version->phaseValue}.");
            }
            if ($version->phase === LanguageVersionPhasesDto::Delivery) {
                return $version;
            }
        }
        if (time() >= $deadline) {
            throw new RuntimeException("Project $projectNumber/$targetLanguage is not ready after $timeoutSeconds s.");
        }
        sleep(5);
    }
}

$version = waitForDelivery($client, $workflowId, $projectNumber, 'es');
if (!$version->isDeliveryConfirmed) {
    $content = $client->projects()->getProjectTranslations($workflowId, $projectNumber, 'es');
    try {
        // ... import $content->items, or download and import each of $content->files ...
        $client->languageVersions()->confirmLanguageVersionDelivery($workflowId, $projectNumber, 'es');
    } catch (Throwable $importFailure) {
        $client->languageVersions()->reportLanguageVersionDeliveryError(
            $workflowId, $projectNumber, 'es', $importFailure->getMessage(), $importFailure->getTraceAsString(),
        );
    }
}
```

In a web request (WordPress, Drupal) do not block: run step 2 from a scheduled job (WP-Cron, Drupal cron, a
queue worker) that checks each open project once per run, or list `getReadyToDeliverProjects` and process
what it returns.

## Models and enums

All models live in `Parlam\TMS\ContentHub\SDK\Models`; their properties are `public readonly`. Request models
are built with named arguments; response models are built by the SDK. Property names are the API's own
field names (`projectNumber`, `targetLanguageIsoCode`, ...).

The enums (`Parlam\TMS\ContentHub\SDK\Models\Enumerations`) are PHP backed enums whose values are the API's
numeric wire values:

| Enum                                   | Cases (value)                                                                                                   |
|----------------------------------------|-----------------------------------------------------------------------------------------------------------------|
| `LanguageVersionPhasesDto`             | Creation (1), Assignment (2), Translation (3), Review (4), Delivery (5)                                         |
| `LanguageVersionStatesDto`             | Initialized (0), InProgress (1), Completed (2), Error (3), Suspended (4)                                        |
| `ProjectAggregateStatesDto`            | Undefined (0), Initializing (2), PendingApproval (3), Rejected (4), Execution (5), Cancelled (6), PendingBudgetApproval (7), BlockedForBalance (8), Completed (10) |
| `CreationModesDto`                     | Files (1), Items (2)                                                                                            |
| `SegmentTypesDto`                      | Text (0), Html (1)                                                                                              |
| `AssignableTranslatorResourceTypesDto` | Provider (0), MTProfile (1), RagProfile (2), User (3), Group (4), SmartAssignment (5), WorkflowDefault (6)      |

**Newer values.** If the server sends a value this SDK version does not know yet, the call does not fail:
the enum property is `null` and the number is available next to it (`$status->stateValue`,
`$version->phaseValue`, `$segment->typeValue`, ...).

## Error handling

| Exception | When |
|-----------|------|
| `ParlamTmsContentHubTokenException` (an `InvalidArgumentException`) | Building credentials from a malformed token or one whose zone has no address. Nothing was sent. |
| `InvalidArgumentException` | An argument is missing or invalid (empty token, empty language code, a create request without an owner, ...). Nothing was sent. |
| `ParlamTmsContentHubApiException` (a `RuntimeException`) | The API answered with a non-2xx status, or with a 2xx body the SDK could not read. |
| `Psr\Http\Client\ClientExceptionInterface` | The request could not be sent at all (DNS, TLS, timeout); thrown by your PSR-18 client. |

`ParlamTmsContentHubApiException` carries everything the answer said:

```php
use Parlam\TMS\ContentHub\SDK\ParlamTmsContentHubApiException;
use Parlam\TMS\ContentHub\SDK\ParlamTmsContentHubErrorCodes;

try {
    $client->projects()->createProjectFromItems($workflowId, $request);
} catch (ParlamTmsContentHubApiException $e) {
    $e->getStatusCode();   // 400
    $e->getErrorCode();    // 'lib.public-api.language-not-supported' (or null)
    $e->getDetails();      // ['language=xx-XX', 'profileId=30']
    $e->getResponseBody(); // the raw body, always kept
    $e->getMessage();      // 'Parlam TMS Content Hub API request failed: 400 Bad Request — lib.public-api.language-not-supported'

    if ($e->getErrorCode() === ParlamTmsContentHubErrorCodes::HUB_REVOKED_PROFILE) {
        // the token was switched off by an administrator
    }
}
```

**Branch on `getErrorCode()`**, not on the message or the status alone: several different situations share
a status, while the codes are a stable contract. (PHP reserves `getCode()` for an integer; it holds the HTTP
status.) The list below is not closed: new codes can appear, so log unknown ones rather than ignore them.
`getDetail('reason')` reads one of the `key=value` lines of `getDetails()`.

**The status says whose move it is:**

| Status | Meaning | What to do |
|--------|---------|------------|
| 400 | The request is wrong (a missing or invalid field, an unknown project, language or file). | Fix the request. Sending it again unchanged fails again. |
| 409 | The request is fine; the language version is not in a state that allows it right now. `isConflict()` is `true`. | Wait and retry (`LANGUAGE_VERSION_IN_TRANSITION`), re-read the status (`LANGUAGE_VERSION_NOT_IN_DELIVERY`, `LANGUAGE_VERSION_STATE_CONFLICT`), treat a repeated confirm as done (`LANGUAGE_VERSION_ALREADY_COMPLETED`), or ask a project manager (`LANGUAGE_VERSION_IN_ERROR`, `LANGUAGE_VERSION_INITIALIZATION_FAILED`). |
| 401 / 403 | The token, or what it is authorised for. | Fix the token or ask for the authorisation. Do not retry in a loop. |
| 5xx | The Hub or Parlam failed. | Retry later. |

Messages name the project by its **number** (the one you sent), never by Parlam's internal id.

**Retrying an action in transition.** Suspend and resume are refused with 409 `LANGUAGE_VERSION_IN_TRANSITION`
while Parlam is still processing the language version: the project is being created (`reason` =
`NotCreatedYet`), the language version is initialising (`Initializing`), a machine translation is running
(`AutoTranslationRunning`), its automatic assignment is about to be sent (`AutoAssignmentPending`), or another
action is in flight (`LanguageVersionActionInFlight`, `ProjectActionInFlight`). The `TRANSITION_*` constants
name these reasons. Poll `getProjectStatus` every 5 seconds and send the same request again once the language
version has settled; give up after a few minutes and report it.

```php
$deadline = time() + 300;
while (true) {
    try {
        $client->languageVersions()->suspendLanguageVersion($workflowId, $projectNumber, 'es', 'Source being corrected');
        break;
    } catch (ParlamTmsContentHubApiException $e) {
        if ($e->getErrorCode() !== ParlamTmsContentHubErrorCodes::LANGUAGE_VERSION_IN_TRANSITION || time() >= $deadline) {
            throw $e;
        }
        sleep(5); // $e->getDetail('reason') says what Parlam is doing
    }
}
```

The Hub's own refusals and the credential:

| Constant | Code | Status | Meaning |
|----------|------|--------|---------|
| `HUB_MISSING_CREDENTIAL` | `missing_credential` | 401 | No token was sent. |
| `HUB_UNKNOWN_PROFILE` | `unknown_profile` | 401 | The Hub does not know this token. Fix the token. |
| `HUB_REVOKED_PROFILE` | `revoked_profile` | 403 | The token was revoked. Retrying will not help. |
| `HUB_WORKFLOW_NOT_AUTHORISED` | `workflow_not_authorised` | 403 | The workflow in the path is not authorised for this token. |
| `HUB_UPSTREAM_UNREACHABLE` | `upstream_unreachable` | 502 | Parlam did not answer the Hub. Retry later. |
| `HUB_NO_TARGET` | `no_target` | 503 | The Hub deployment has no Parlam destination. Retry later. |
| `HUB_ALREADY_ROUTED` | `already_routed` | 508 | A routing loop between deployments. Not your fault. |
| `PROFILE_UNKNOWN` | `public-api.profile-unknown` | 403 | Parlam has no profile for this token. |
| `PROFILE_REVOKED` | `public-api.profile-revoked` | 403 | Parlam's side of a revoked token. |
| `WORKFLOW_NOT_AUTHORISED` | `public-api.workflow-not-authorised` | 403 | The workflow is not authorised for this token (noticed by Parlam). |

Parlam's request refusals, all **400** (fix the request):

| Constant | Code | Meaning (details) |
|----------|------|-------------------|
| `PROJECT_ITEMS_REQUIRED` | `backend-error.project-items-required` | No items (the SDK refuses an empty list before sending). |
| `TARGET_LANGUAGES_REQUIRED` | `backend-error.target-languages-required` | No target language (the SDK refuses this before sending). |
| `TARGET_LANGUAGE_EQUALS_SOURCE` | `backend-error.target-language-equals-source` | A target language is the source language. |
| `DUPLICATE_TARGET_LANGUAGE` | `backend-error.duplicate-target-language` | The same target language twice. |
| `LANGUAGE_CODE_REQUIRED` | `backend-error.language-code-required` | An empty language code. |
| `UNKNOWN_LANGUAGE_CODE` | `backend-error.unknown-language-code` | A code that is not shaped like a language code. Through the Content Hub such a code is usually refused earlier as `LANGUAGE_NOT_SUPPORTED`. |
| `LANGUAGE_NOT_SUPPORTED` | `lib.public-api.language-not-supported` | A language code Parlam does not work in (`language`). |
| `CONTENT_TYPE_REQUIRED` | `backend-error.content-type-required` | No content type, and the workflow does not force one. |
| `CONTENT_TYPE_NOT_ALLOWED_IN_WORKFLOW` | `backend-error.content-type-not-allowed-in-workflow` | A content type that is not one of the workflow's. |
| `WORKFLOW_IS_STOPPED` | `backend-error.workflow-is-stopped` | The workflow is stopped and accepts no new projects. |
| `WORKFLOW_HAS_NO_FORCED_DEPARTMENT` | `backend-error.workflow-has-no-forced-department` | The workflow has no department pinned, so it cannot create API projects. |
| `OWNER_USERNAME_REQUIRED` | `backend-error.owner-username-required` | No owner username. |
| `OWNER_USER_ID_REQUIRED` | `backend-error.owner-user-id-required` | A non-positive owner user id. |
| `OWNER_NOT_IN_DEPARTMENT` | `backend-error.owner-not-in-department` | The owner is not a member or PM of the workflow's department. |
| `USER_NOT_IN_VOCABULARY` | `public-api.user-not-in-vocabulary` | The owner username is not in your profile's user mapping (`username`). |
| `OWNER_USER_ID_NOT_ALLOWED` | `public-api.owner-user-id-not-allowed` | `ownerUserId` sent by a connector that must send `ownerUsername`. |
| `FILE_FILTER_PROFILE_NOT_FOUND` | `backend-error.file-filter-profile-not-found` | A `filterKey` naming a filter profile (`P-…`) that does not exist. |
| `FILTER_KEY_INVALID` | `public-api.filter-key-invalid` | A `filterKey` that is not a filter key at all (`filterKey`, `filename`). |
| `FILTER_NOT_VALID_FOR_FILE` | `public-api.filter-not-valid-for-file` | A `filterKey` that is not among the filters offered for the file's extension (`filterKey`, `filename`, `extension`). |
| `TEMP_FILE_NOT_FOUND` | `public-api.temp-file-not-found` | A `tempFileId` never uploaded or expired: upload the file again (`tempFileId`, `filename`). |
| `COST_CENTER_NOT_AVAILABLE` | `public-api.cost-center-not-available` | A cost center not available for the workflow's department. |
| `DUPLICATE_ITEM_KEY` | `public-api.duplicate-item-key` | Two items of one request share a key (`itemKey`). |
| `DUPLICATE_SEGMENT_KEY` | `public-api.duplicate-segment-key` | Two segments of one item share a key (`itemKey`, `segmentKey`). The same key in different items is fine. |
| `ITEM_WITHOUT_SEGMENTS` | `public-api.item-without-segments` | An item with no segments (`itemKey`). |
| `SEGMENT_KEY_REQUIRED` | `public-api.segment-key-required` | A segment with an empty or blank key (`itemKey`). An empty segment *value* is accepted. |
| `PROJECT_NOT_FOUND` | `public-api.project-not-found` | No project with that number in this workflow. |
| `WORKFLOW_NOT_FOUND` | `public-api.workflow-not-found` | The workflow does not exist (`workflowId`). |
| `LANGUAGE_VERSION_NOT_FOUND` | `public-api.language-version-not-found` | The project has no language version for that target language (`projectNumber`, `targetLanguage`). |
| `LANGUAGE_VERSION_NOT_IN_DELIVERY` | `public-api.language-version-not-in-delivery` | On `getProjectTranslations`: not in Delivery yet, or not created yet. Keep polling (`projectNumber`, `targetLanguage`, `state`). |
| `TRANSLATED_FILE_NOT_FOUND` | `public-api.translated-file-not-found` | The language version has no translated file to download. |

Parlam's state conflicts, all **409** (the request is fine; `isConflict()` is `true`):

| Constant | Code | Meaning | What to do |
|----------|------|---------|------------|
| `LANGUAGE_VERSION_IN_TRANSITION` | `public-api.language-version-in-transition` | Suspend or resume while Parlam is still processing the language version, or any action (confirm, delivery-error too) before it exists (`reason` = `NotCreatedYet`). | Retry the same request once the status settles (above). |
| `LANGUAGE_VERSION_NOT_IN_DELIVERY` | `public-api.language-version-not-in-delivery` | Confirm or report a delivery error before Delivery. | Poll until Delivery, then send it again. |
| `LANGUAGE_VERSION_ALREADY_COMPLETED` | `public-api.language-version-already-completed` | Confirm or report a delivery error on a language version that is already Completed (`projectNumber`, `state`, `targetLanguage`). | A repeated confirm: treat it as done. A late delivery error: it can no longer be reported; tell a project manager if needed. |
| `LANGUAGE_VERSION_NOT_SUSPENDED` | `public-api.language-version-not-suspended` | Resume of a language version that is not suspended (`state`). | Nothing to resume. |
| `LANGUAGE_VERSION_IN_ERROR` | `public-api.language-version-in-error` | Parlam failed on the language version (`reason`, `errorStage`). A delivery error you reported yourself does not count. | Ask a project manager. |
| `LANGUAGE_VERSION_INITIALIZATION_FAILED` | `public-api.language-version-initialization-failed` | The project failed to initialise (status: Creation / Error). | Ask a project manager; retrying does not help. |
| `LANGUAGE_VERSION_STATE_CONFLICT` | `public-api.language-version-state-conflict` | The language version moved between Parlam's check and the action. | Re-read the status and decide again. |

`USER_NOT_FOUND` (`public-api.user-not-found`) is deprecated: no longer sent, kept for existing code.

`HUB_*` codes come from the Content Hub itself; the others from Parlam, relayed unchanged. Errors with no
code (for example a 502 HTML page from a load balancer) still give you the status and the raw body. A Parlam
server older than 2026-12-13 sent the `backend-error.*` keys with an empty `internalCode`; the SDK then takes
the key from the body's message, so `getErrorCode()` is the same with either server.

## HTTP client and proxy

**Zero configuration.** With no HTTP client given, the SDK finds an installed PSR-18 client and PSR-17
factories through [`php-http/discovery`](https://docs.php-http.org/en/latest/discovery.html).

**Your own client.** Pass any PSR-18 client (and optionally the PSR-17 factories), for example to set
timeouts:

```php
$http = new GuzzleHttp\Client(['timeout' => 60, 'connect_timeout' => 10]);
$client = new ParlamTmsContentHubClient($credentials, $http);
```

**Proxy.** For a corporate egress proxy, use `withProxy()`:

```php
use Parlam\TMS\ContentHub\SDK\ProxySettings;

$client = ParlamTmsContentHubClient::withProxy($credentials, new ProxySettings('http://proxy.corp:8080', 'user', 'secret'));
```

PSR-18 has no proxy setting, so `withProxy()` builds the client itself:

- with **Guzzle 7** installed: `new GuzzleHttp\Client(['proxy' => 'http://user:secret@proxy.corp:8080'])`;
- otherwise with **Symfony HttpClient**: `new Psr18Client(HttpClient::create(['proxy' => ...]))`;
- with neither, it throws a `LogicException`.

The login and password are percent-encoded into the proxy URL and sent as `Proxy-Authorization: Basic`.
Without a login the proxy is used unauthenticated (unlike .NET, PHP has no "default network credentials").
With any other client, configure the proxy on that client yourself; `$proxySettings->toProxyUrl()` gives you
the URL to use.

## WordPress and Drupal

- **Composer.** Install the SDK with Composer in your plugin or module and load `vendor/autoload.php`. In
  WordPress, prefer bundling a PSR-18 client with the plugin (for example Guzzle), and consider prefixing
  the vendor namespaces (with a tool such as PHP-Scoper or Strauss) to avoid clashes with other plugins that
  ship different versions of the same libraries. Drupal core already ships Guzzle, which discovery finds.
- **Token storage.** Store the token as a secret: a `wp-config.php` constant or environment variable, or
  Drupal's Key module, not in a regular option that is exported or shown in the admin.
- **Timeouts.** Shared hosting often limits execution time: pass your own client with sensible timeouts and
  do uploads and polling from cron (WP-Cron, Drupal queue workers) rather than in a page request.
- **Proxies.** Sites behind a corporate proxy can use `withProxy()` (see above).

## Versioning

The SDK follows [Semantic Versioning](https://semver.org/): breaking changes only in a new major version.
`ParlamTmsContentHubClient::VERSION` holds the version and is sent in the `User-Agent` header. Changes are
listed in [CHANGELOG.md](CHANGELOG.md). Classes, methods and properties marked `@internal` are not part of
the public API and may change in any release.

## Licence

Licensed under the [Apache License, Version 2.0](LICENSE) (`Apache-2.0`); see also [NOTICE](NOTICE).
Unless required by applicable law or agreed to in writing, the SDK is distributed on an "AS IS" basis,
without warranties or conditions of any kind.

"Parlam" and "Parlam TMS Content Hub" are trademarks of Parlam. The licence grants no right to use them
(Apache License 2.0, section 6), except as required for reasonable and customary use in describing the origin
of the SDK and reproducing the content of the NOTICE file.

The licence covers the code of this SDK only. Access to the Parlam TMS Content Hub API, and its use, are
governed by your agreement with Parlam and its [Terms and conditions](https://www.parlam.com/terms-conditions), not by this
licence.
