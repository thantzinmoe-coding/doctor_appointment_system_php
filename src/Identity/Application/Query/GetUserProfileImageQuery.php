<?php

declare(strict_types=1);

namespace App\Identity\Application\Query;

final class GetUserProfileImageQuery
{
    public function __construct(
        public readonly int $userId
    ) {
    }
}
