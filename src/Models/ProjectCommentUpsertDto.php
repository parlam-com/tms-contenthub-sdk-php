<?php

declare(strict_types=1);

namespace Parlam\TMS\ContentHub\SDK\Models;

/**
 * Request body carrying a comment, sent when suspending or resuming a language version.
 */
final class ProjectCommentUpsertDto implements \JsonSerializable
{
    /**
     * @param string $comment the comment text, visible to project managers and translators
     */
    public function __construct(
        public readonly string $comment = '',
    ) {
    }

    /**
     * @return array<string, mixed>
     */
    public function jsonSerialize(): array
    {
        return ['comment' => $this->comment];
    }
}
