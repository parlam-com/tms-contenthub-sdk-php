<?php

declare(strict_types=1);

namespace Parlam\TMS\ContentHub\SDK\Models;

use Parlam\TMS\ContentHub\SDK\Internal\JsonObject;
use Parlam\TMS\ContentHub\SDK\Models\Enumerations\ProjectAggregateStatesDto;

/**
 * Summary of a project returned by the listing operations.
 */
final class ProjectListItemDto
{
    /**
     * @param int                            $projectNumber       public project number (as shown in the Parlam
     *                                                            back-office); use it with every project operation
     * @param string                         $name                the project title
     * @param ProjectAggregateStatesDto|null $state               current project state; it says nothing about
     *                                                            translation progress (read the language versions
     *                                                            of `getProjectStatus()` for that). `null` when the
     *                                                            server sent a value newer than this SDK
     * @param int                            $stateValue          the raw wire value of the state
     * @param string|null                    $externalReferenceId the caller-defined correlation key given at creation
     * @param \DateTimeImmutable             $createdAtUtc        when the project was created (UTC)
     */
    public function __construct(
        public readonly int $projectNumber,
        public readonly string $name,
        public readonly ?ProjectAggregateStatesDto $state,
        public readonly int $stateValue,
        public readonly ?string $externalReferenceId,
        public readonly \DateTimeImmutable $createdAtUtc,
    ) {
    }

    /** @internal */
    public static function fromJson(JsonObject $json): self
    {
        $state = $json->int('state');

        return new self(
            $json->int('projectNumber'),
            $json->string('name'),
            ProjectAggregateStatesDto::tryFrom($state),
            $state,
            $json->nullableString('externalReferenceId'),
            $json->dateTime('createdAtUtc'),
        );
    }
}
