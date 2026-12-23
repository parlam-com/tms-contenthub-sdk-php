<?php

declare(strict_types=1);

namespace Parlam\TMS\ContentHub\SDK\Models;

use Parlam\TMS\ContentHub\SDK\Internal\JsonObject;
use Parlam\TMS\ContentHub\SDK\Models\Enumerations\ProjectAggregateStatesDto;

/**
 * Current status of a translation project, including the state of each language version.
 */
final class ProjectStatusDto
{
    /**
     * @param int                             $projectNumber    public project number
     * @param string                          $projectName      the project title
     * @param ProjectAggregateStatesDto|null  $state            overall project state; a project stays in
     *                                                          `Execution` for its whole working life, so read
     *                                                          `$languageVersions` to know what is ready.
     *                                                          `null` when newer than this SDK
     * @param int                             $stateValue       the raw wire value of the state
     * @param list<LanguageVersionStatusDto>  $languageVersions one entry per target language
     */
    public function __construct(
        public readonly int $projectNumber,
        public readonly string $projectName,
        public readonly ?ProjectAggregateStatesDto $state,
        public readonly int $stateValue,
        public readonly array $languageVersions,
    ) {
    }

    /** @internal */
    public static function fromJson(JsonObject $json): self
    {
        $state = $json->int('state');

        return new self(
            $json->int('projectNumber'),
            $json->string('projectName'),
            ProjectAggregateStatesDto::tryFrom($state),
            $state,
            $json->list('languageVersions', LanguageVersionStatusDto::fromJson(...)),
        );
    }
}
