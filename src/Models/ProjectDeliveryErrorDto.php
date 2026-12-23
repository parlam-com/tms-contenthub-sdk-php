<?php

declare(strict_types=1);

namespace Parlam\TMS\ContentHub\SDK\Models;

use Parlam\TMS\ContentHub\SDK\Internal\Json;

/**
 * Error details reported when the caller's system fails to process delivered content.
 */
final class ProjectDeliveryErrorDto implements \JsonSerializable
{
    /**
     * @param string      $message    human-readable description of the failure; visible to the project manager
     * @param string|null $stackTrace optional technical detail to aid diagnosis; not shown to translators
     */
    public function __construct(
        public readonly string $message,
        public readonly ?string $stackTrace = null,
    ) {
    }

    /**
     * @return array<string, mixed>
     */
    public function jsonSerialize(): array
    {
        return Json::withoutNulls(['message' => $this->message, 'stackTrace' => $this->stackTrace]);
    }
}
