<?php

declare(strict_types=1);

namespace Parlam\TMS\ContentHub\SDK\Models;

use Parlam\TMS\ContentHub\SDK\Internal\JsonObject;
use Parlam\TMS\ContentHub\SDK\Models\Enumerations\LanguageVersionPhasesDto;
use Parlam\TMS\ContentHub\SDK\Models\Enumerations\LanguageVersionStatesDto;

/**
 * Status of a single language version (one source language to one target language), identified within
 * the project by its {@see $targetLanguageIsoCode}.
 *
 * When {@see $phase} is {@see LanguageVersionPhasesDto::Delivery} and {@see $isDeliveryConfirmed} is false,
 * the translated content is ready to retrieve and confirm ({@see $state} is then
 * {@see LanguageVersionStatesDto::InProgress}, or `Error` after a reported delivery error). Once confirmed,
 * the state is {@see LanguageVersionStatesDto::Completed}.
 */
final class LanguageVersionStatusDto
{
    /**
     * @param string                        $sourceLanguageIsoCode source language code of this language version
     * @param string                        $targetLanguageIsoCode target language code; the identifier the
     *                                                             language-version operations take
     * @param LanguageVersionPhasesDto|null $phase                 current workflow phase (`null` when the server sent
     *                                                             a value newer than this SDK)
     * @param int                           $phaseValue            the raw wire value of the phase
     * @param LanguageVersionStatesDto|null $state                 current state within the phase (`null` when newer
     *                                                             than this SDK)
     * @param int                           $stateValue            the raw wire value of the state
     * @param bool                          $isDeliveryConfirmed   whether the caller has already confirmed delivery
     */
    public function __construct(
        public readonly string $sourceLanguageIsoCode,
        public readonly string $targetLanguageIsoCode,
        public readonly ?LanguageVersionPhasesDto $phase,
        public readonly int $phaseValue,
        public readonly ?LanguageVersionStatesDto $state,
        public readonly int $stateValue,
        public readonly bool $isDeliveryConfirmed,
    ) {
    }

    /** @internal */
    public static function fromJson(JsonObject $json): self
    {
        $phase = $json->int('phase');
        $state = $json->int('state');

        return new self(
            $json->string('sourceLanguageIsoCode'),
            $json->string('targetLanguageIsoCode'),
            LanguageVersionPhasesDto::tryFrom($phase),
            $phase,
            LanguageVersionStatesDto::tryFrom($state),
            $state,
            $json->bool('isDeliveryConfirmed'),
        );
    }
}
