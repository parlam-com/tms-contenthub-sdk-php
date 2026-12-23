<?php

declare(strict_types=1);

namespace Parlam\TMS\ContentHub\SDK\Models;

use Parlam\TMS\ContentHub\SDK\Internal\JsonObject;

/**
 * The languages a workflow can work with, split by role. A language configured for both roles is in both lists.
 */
final class WorkflowLanguagesDto
{
    /**
     * @param list<LanguageDto> $sources languages usable as `sourceLanguageIsoCode` when creating a project
     * @param list<LanguageDto> $targets languages usable in `targetLanguageIsoCodes` when creating a project
     */
    public function __construct(
        public readonly array $sources = [],
        public readonly array $targets = [],
    ) {
    }

    /** @internal */
    public static function fromJson(JsonObject $json): self
    {
        return new self(
            $json->list('sources', LanguageDto::fromJson(...)),
            $json->list('targets', LanguageDto::fromJson(...)),
        );
    }
}
