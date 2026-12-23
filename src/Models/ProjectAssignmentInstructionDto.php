<?php

declare(strict_types=1);

namespace Parlam\TMS\ContentHub\SDK\Models;

use Parlam\TMS\ContentHub\SDK\Internal\Json;

/**
 * Overrides the translator assignment for a single target language at project creation. Supply one
 * instruction per target language you want to control; omit a language to fall back to the workflow's
 * own assignment rules.
 */
final class ProjectAssignmentInstructionDto implements \JsonSerializable
{
    /**
     * @param string      $targetLanguageIsoCode          one of the create request's target languages
     * @param string|null $assignableTranslatorResourceId a concrete resource id from `getTranslators()`,
     *                                                    {@see AssignableTranslatorResources::WORKFLOW_DEFAULT}
     *                                                    (delegate to the workflow's rules), or `null`
     *                                                    (DoNotAssign: leave the job unassigned)
     */
    public function __construct(
        public readonly string $targetLanguageIsoCode,
        public readonly ?string $assignableTranslatorResourceId = null,
    ) {
    }

    /**
     * @return array<string, mixed>
     */
    public function jsonSerialize(): array
    {
        return Json::withoutNulls([
            'targetLanguageIsoCode' => $this->targetLanguageIsoCode,
            'assignableTranslatorResourceId' => $this->assignableTranslatorResourceId,
        ]);
    }
}
