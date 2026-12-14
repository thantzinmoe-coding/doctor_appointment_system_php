<?php

declare(strict_types=1);

namespace App\Identity\Application\Query;

use App\Identity\Domain\Repository\UserRepositoryInterface;

final class GetUserProfileImageHandler
{
    public function __construct(
        private readonly UserRepositoryInterface $users
    ) {
    }

    public function __invoke(GetUserProfileImageQuery $query): ?string
    {
        $user = $this->users->findById($query->userId);
        return $user?->profileImage();
    }
}
