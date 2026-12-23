<?php

declare(strict_types=1);

namespace Parlam\TMS\ContentHub\SDK\Models;

use Parlam\TMS\ContentHub\SDK\Internal\JsonObject;

/**
 * The tree of assignable translator resources available for a workflow and language pair, returned by
 * `catalogs()->getTranslators()`. Resources are grouped by kind; pick the
 * {@see AssignableTranslatorResourceDto::$assignableTranslatorResourceId} of a node to use as
 * {@see ProjectAssignmentInstructionDto::$assignableTranslatorResourceId}.
 */
final class AssignableTranslatorResourceTreeDto
{
    /**
     * @param list<AssignableTranslatorResourceDto> $providers                      provider connectors (external vendors)
     * @param list<AssignableTranslatorResourceDto> $mtProfiles                     machine-translation profiles
     * @param list<AssignableTranslatorResourceDto> $ragProfiles                    RAG profiles
     * @param list<AssignableTranslatorResourceDto> $users                          individual human translators
     * @param list<AssignableTranslatorResourceDto> $groups                         groups of translators
     * @param list<AssignableTranslatorResourceDto> $smartAssignments               smart-assignment resources
     * @param bool                                  $workflowDefaultSettingsEnabled `true` when the workflow's content
     *                                                                              settings use SmartAssignment; `false`
     *                                                                              when it is configured for manual assignment
     */
    public function __construct(
        public readonly array $providers = [],
        public readonly array $mtProfiles = [],
        public readonly array $ragProfiles = [],
        public readonly array $users = [],
        public readonly array $groups = [],
        public readonly array $smartAssignments = [],
        public readonly bool $workflowDefaultSettingsEnabled = false,
    ) {
    }

    /** @internal */
    public static function fromJson(JsonObject $json): self
    {
        $map = AssignableTranslatorResourceDto::fromJson(...);

        return new self(
            $json->list('providers', $map),
            $json->list('mtProfiles', $map),
            $json->list('ragProfiles', $map),
            $json->list('users', $map),
            $json->list('groups', $map),
            $json->list('smartAssignments', $map),
            $json->bool('workflowDefaultSettingsEnabled'),
        );
    }
}
