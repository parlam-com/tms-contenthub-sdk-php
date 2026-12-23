<?php

declare(strict_types=1);

namespace Parlam\TMS\ContentHub\SDK;

/**
 * The stable codes a refusal can carry in {@see ParlamTmsContentHubApiException::getErrorCode()}. Branch on
 * these rather than on the prose next to them: the strings are a wire contract, never localised and never
 * reworded.
 *
 * **Two families, because there are two answering parties.** A call from this SDK reaches the Content
 * Hub's `REST_API` connector, which relays it to Parlam. The `HUB_*` codes are the refusals the Hub issues
 * by itself and arrive as `{ "error": { "code", "message" } }`. Everything else is Parlam's own answer,
 * relayed unchanged, carrying its code in `internalCode`. A caller that wants to know *who* refused can
 * tell by the prefix; a caller that only wants to know *what to do* does not have to.
 *
 * **The status says whose move it is.** 400: the request is wrong; fix it, sending it again unchanged will
 * fail again. 409: the request is fine but the language version is not in a state that allows it; wait and
 * retry ({@see LANGUAGE_VERSION_IN_TRANSITION}) or ask a project manager ({@see LANGUAGE_VERSION_IN_ERROR},
 * {@see LANGUAGE_VERSION_INITIALIZATION_FAILED}). 401/403: the credential or its authorisations.
 *
 * **There is no reason-phrase contract on this connector.** The status code means what it says and the
 * body is an ordinary JSON error document.
 *
 * **The list is not exhaustive and must not be treated as closed.** Parlam adds codes as it grows
 * endpoints, and an unrecognised code is a refusal to surface to an operator, not an error to swallow.
 */
final class ParlamTmsContentHubErrorCodes
{
    /** 401: no credential was sent at all. A client that is not configured. */
    public const HUB_MISSING_CREDENTIAL = 'missing_credential';

    /**
     * 401: the Hub does not recognise the token: it was never issued, or the profile behind it is gone.
     * The one code here that *does* mean "fix your token".
     */
    public const HUB_UNKNOWN_PROFILE = 'unknown_profile';

    /**
     * 403: the token is known and switched off. An administrator revoked it; somebody can undo that.
     * Retrying with the same token is pointless, and re-issuing one is not the caller's move.
     */
    public const HUB_REVOKED_PROFILE = 'revoked_profile';

    /**
     * 403: the workflow named in the path is not on this token's authorised list. The Hub catches this
     * early only when the workflow is in the URL; the same situation noticed by Parlam arrives as
     * {@see WORKFLOW_NOT_AUTHORISED}.
     */
    public const HUB_WORKFLOW_NOT_AUTHORISED = 'workflow_not_authorised';

    /**
     * 508: the request had already been routed by a Content Hub and came back to one: a destination is
     * pointing back at the Hub. A deployment fault, not the caller's.
     */
    public const HUB_ALREADY_ROUTED = 'already_routed';

    /** 503: this Hub deployment has no Parlam destination configured. Retrying later is the right move. */
    public const HUB_NO_TARGET = 'no_target';

    /** 502: Parlam did not answer the Hub. Retrying later is the right move; the credential is not at fault. */
    public const HUB_UPSTREAM_UNREACHABLE = 'upstream_unreachable';

    /** 403: Parlam has no profile for this credential. It was deleted, or the token belongs to another Parlam. */
    public const PROFILE_UNKNOWN = 'public-api.profile-unknown';

    /** 403: the profile exists and is revoked. Parlam's side of {@see HUB_REVOKED_PROFILE}. */
    public const PROFILE_REVOKED = 'public-api.profile-revoked';

    /** 403: the profile is active but this workflow is not on its authorised list. Ask for it to be added. */
    public const WORKFLOW_NOT_AUTHORISED = 'public-api.workflow-not-authorised';

    /**
     * 400: a language code Parlam does not work in. Your mapping, if you have one, renames the codes it
     * lists and leaves the rest alone, and then every code has to be one of the workflow's languages.
     */
    public const LANGUAGE_NOT_SUPPORTED = 'lib.public-api.language-not-supported';

    /**
     * 400: a username the profile's user mapping does not define, or any username sent by a profile with
     * no user mapping: usernames are translated only through the mapping.
     */
    public const USER_NOT_IN_VOCABULARY = 'public-api.user-not-in-vocabulary';

    /**
     * No longer emitted: a username is never matched against Parlam users directly any more, so one a
     * profile without a mapping sends is {@see USER_NOT_IN_VOCABULARY}. Kept so existing branches still work.
     *
     * @deprecated use {@see USER_NOT_IN_VOCABULARY}
     */
    public const USER_NOT_FOUND = 'public-api.user-not-found';

    /**
     * 400: the owner was named by Parlam user id by a profile whose connector uses a user mapping. Send
     * the username instead; only connectors without a user mapping (WPML) may name the owner by id.
     */
    public const OWNER_USER_ID_NOT_ALLOWED = 'public-api.owner-user-id-not-allowed';

    // Parlam's request refusals (400: fix the request) --------------------------------------------------
    //
    // Every public-API refusal carries its code in `internalCode`. A refusal whose wording is a translatable
    // `backend-error.*` key uses that key as its code; the others have a `public-api.*` code and a sentence
    // that names the project NUMBER (never Parlam's internal id), the file or the filter. The specifics are
    // `key=value` lines in getDetails().
    //
    // Servers older than 2026-12-13 sent the `backend-error.*` keys with an empty `internalCode`; this SDK then
    // takes the key from the body's message, so getErrorCode() is the same either way.

    /** 400: a from-items request with no items (the SDK refuses an empty list before sending). */
    public const PROJECT_ITEMS_REQUIRED = 'backend-error.project-items-required';

    /** 400: no target language at all (the SDK refuses an empty list before sending). */
    public const TARGET_LANGUAGES_REQUIRED = 'backend-error.target-languages-required';

    /** 400: a target language is the source language. */
    public const TARGET_LANGUAGE_EQUALS_SOURCE = 'backend-error.target-language-equals-source';

    /** 400: the same target language is listed twice. */
    public const DUPLICATE_TARGET_LANGUAGE = 'backend-error.duplicate-target-language';

    /** 400: an empty language code (source or target). */
    public const LANGUAGE_CODE_REQUIRED = 'backend-error.language-code-required';

    /**
     * 400: a language code that is not even shaped like one (it cannot be parsed). A well-formed code Parlam
     * does not work in is {@see LANGUAGE_NOT_SUPPORTED} instead.
     */
    public const UNKNOWN_LANGUAGE_CODE = 'backend-error.unknown-language-code';

    /** 400: no content type was given and the workflow does not force one. */
    public const CONTENT_TYPE_REQUIRED = 'backend-error.content-type-required';

    /** 400: a content type that is not one of the workflow's content types. */
    public const CONTENT_TYPE_NOT_ALLOWED_IN_WORKFLOW = 'backend-error.content-type-not-allowed-in-workflow';

    /** 400: a `filterKey` naming a filter profile (`P-…`) that does not exist. */
    public const FILE_FILTER_PROFILE_NOT_FOUND = 'backend-error.file-filter-profile-not-found';

    /** 400: no owner username was given (resolve user, project creation). */
    public const OWNER_USERNAME_REQUIRED = 'backend-error.owner-username-required';

    /** 400: the owner was named by a non-positive Parlam user id. */
    public const OWNER_USER_ID_REQUIRED = 'backend-error.owner-user-id-required';

    /** 400: the workflow has no department pinned in its authorization settings: no API projects. */
    public const WORKFLOW_HAS_NO_FORCED_DEPARTMENT = 'backend-error.workflow-has-no-forced-department';

    /** 400: the resolved owner is not a member or PM of the workflow's department. */
    public const OWNER_NOT_IN_DEPARTMENT = 'backend-error.owner-not-in-department';

    /** 400: the workflow is stopped and accepts no new projects. */
    public const WORKFLOW_IS_STOPPED = 'backend-error.workflow-is-stopped';

    /** 400: no project with that number in this workflow. Details: none. */
    public const PROJECT_NOT_FOUND = 'public-api.project-not-found';

    /** 400: the project has no language version for that target language. Details: `projectNumber`, `targetLanguage`. */
    public const LANGUAGE_VERSION_NOT_FOUND = 'public-api.language-version-not-found';

    /**
     * The language version has not reached Delivery. **400** on `getProjectTranslations` (wait and read again);
     * **409** on `confirmLanguageVersionDelivery` and `reportLanguageVersionDeliveryError` before Delivery.
     * (Servers before release 1969 also answered this to an action on a Completed language version; that
     * is now {@see LANGUAGE_VERSION_ALREADY_COMPLETED}.) Details: `projectNumber`, `targetLanguage`, `state`.
     */
    public const LANGUAGE_VERSION_NOT_IN_DELIVERY = 'public-api.language-version-not-in-delivery';

    /** 400: the language version has no translated file to download. */
    public const TRANSLATED_FILE_NOT_FOUND = 'public-api.translated-file-not-found';

    /** 400: the workflow does not exist. Details: `workflowId`. */
    public const WORKFLOW_NOT_FOUND = 'public-api.workflow-not-found';

    /** 400: a `tempFileId` that names no uploaded file: never uploaded, or expired. Upload it again. Details: `tempFileId`, `filename`. */
    public const TEMP_FILE_NOT_FOUND = 'public-api.temp-file-not-found';

    /** 400: a `filterKey` that is not a filter key at all (malformed, or of no known type). Details: `filterKey`, `filename`. */
    public const FILTER_KEY_INVALID = 'public-api.filter-key-invalid';

    /**
     * 400: a well-formed `filterKey` that is not among the filters offered for the file's extension (what
     * `getFiltersByExtension()` returns), so it cannot read the file. Details: `filterKey`, `filename`, `extension`.
     */
    public const FILTER_NOT_VALID_FOR_FILE = 'public-api.filter-not-valid-for-file';

    /** 400: a cost center that is not available for the workflow's department. */
    public const COST_CENTER_NOT_AVAILABLE = 'public-api.cost-center-not-available';

    /** 400: two items of one from-items request share a key. Details: `itemKey`. */
    public const DUPLICATE_ITEM_KEY = 'public-api.duplicate-item-key';

    /**
     * 400: two segments of one item share a key. Details: `itemKey`, `segmentKey`. The same segment key in
     * different items is valid.
     */
    public const DUPLICATE_SEGMENT_KEY = 'public-api.duplicate-segment-key';

    /** 400: an item with no segments (an empty list, or no `segments` at all). Details: `itemKey`. */
    public const ITEM_WITHOUT_SEGMENTS = 'public-api.item-without-segments';

    /** 400: a segment whose key is empty or whitespace. Details: `itemKey`. An empty segment value is accepted. */
    public const SEGMENT_KEY_REQUIRED = 'public-api.segment-key-required';

    // Parlam's state conflicts (409: the request is fine, the language version is not ready for it) -------

    /**
     * 409: suspend or resume of a language version the server is still processing: the project is still
     * being created, the language version is initialising, an automatic (MT/RAG/full-memory-match)
     * translation is running, its automatic assignment is about to be sent, or another action on it or its
     * project is in flight. The request is valid: **retry it** once the status shows the language version
     * settled (poll `getProjectStatus` every 5 seconds, then send it again). Details: `projectNumber`,
     * `targetLanguage`, `reason` (one of the `TRANSITION_*` values).
     */
    public const LANGUAGE_VERSION_IN_TRANSITION = 'public-api.language-version-in-transition';

    /**
     * 409: suspend or resume of a language version whose project failed to initialise (its status shows
     * Creation / Error). Retrying will not help until the project is repaired in Parlam: ask a project manager.
     */
    public const LANGUAGE_VERSION_INITIALIZATION_FAILED = 'public-api.language-version-initialization-failed';

    /**
     * 409: the language version is in error (an operation on it failed in Parlam). Confirming, resuming or
     * reporting a delivery error is refused until a project manager resolves it. Details include `reason`.
     * A delivery error the client reported itself does not count: confirming after it is allowed.
     */
    public const LANGUAGE_VERSION_IN_ERROR = 'public-api.language-version-in-error';

    /**
     * 409: confirm-delivery or delivery-error on a language version that is already Completed (its delivery was
     * confirmed). A repeated confirmation can be **treated as done**; a delivery error can no longer be
     * reported. Details: `projectNumber`, `state` (`Completed`), `targetLanguage`.
     */
    public const LANGUAGE_VERSION_ALREADY_COMPLETED = 'public-api.language-version-already-completed';

    /** 409: resume of a language version that is not suspended. Details: `projectNumber`, `targetLanguage`, `state`. */
    public const LANGUAGE_VERSION_NOT_SUSPENDED = 'public-api.language-version-not-suspended';

    /**
     * 409: the language version moved between Parlam's check and the action (a race). Read the status and
     * decide again.
     */
    public const LANGUAGE_VERSION_STATE_CONFLICT = 'public-api.language-version-state-conflict';

    // The `reason` detail of LANGUAGE_VERSION_IN_TRANSITION ------------------------------------------------

    /** The project is still being created: the language version does not exist yet. */
    public const TRANSITION_NOT_CREATED_YET = 'NotCreatedYet';

    /** The language version is initialising. */
    public const TRANSITION_INITIALIZING = 'Initializing';

    /** An action on this language version is in flight. */
    public const TRANSITION_LANGUAGE_VERSION_ACTION_IN_FLIGHT = 'LanguageVersionActionInFlight';

    /** An action on the whole project (approve, cancel, reset…) is in flight. */
    public const TRANSITION_PROJECT_ACTION_IN_FLIGHT = 'ProjectActionInFlight';

    /** A machine, RAG or full-memory-match translation is running on it. */
    public const TRANSITION_AUTO_TRANSLATION_RUNNING = 'AutoTranslationRunning';

    /** Its automatic assignment is about to be sent. */
    public const TRANSITION_AUTO_ASSIGNMENT_PENDING = 'AutoAssignmentPending';

    private function __construct()
    {
    }
}
