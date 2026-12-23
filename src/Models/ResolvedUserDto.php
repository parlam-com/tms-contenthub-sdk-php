<?php

declare(strict_types=1);

namespace Parlam\TMS\ContentHub\SDK\Models;

use Parlam\TMS\ContentHub\SDK\Internal\JsonObject;

/**
 * A Parlam user resolved from one of your usernames through your token's user mapping (or, for a connector
 * without one, named by Parlam user id).
 */
final class ResolvedUserDto
{
    /**
     * @param int    $userId   the user's id in Parlam
     * @param string $fullName the user's full name as configured in Parlam (`Jane Doe`), for display
     * @param string $username your username that was resolved, echoed back exactly as you sent it (matching is
     *                         case-insensitive); empty when the user was named by `userId`
     */
    public function __construct(
        public readonly int $userId,
        public readonly string $fullName,
        public readonly string $username,
    ) {
    }

    /** @internal */
    public static function fromJson(JsonObject $json): self
    {
        return new self($json->int('userId'), $json->string('fullName'), $json->string('username'));
    }
}
