<?php

declare(strict_types=1);

namespace App\Identity\Application\Query;

use App\Identity\Application\DTO\UserProfileDto;
use App\Identity\Domain\Repository\UserRepositoryInterface;

final class GetUserProfileHandler
{
    public function __construct(
        private readonly UserRepositoryInterface $users
    ) {
    }

    public function __invoke(GetUserProfileQuery $query): ?UserProfileDto
    {
        $user = $this->users->findById($query->userId);
        if ($user === null) {
            return null;
        }

        return new UserProfileDto(
            $user->userId() ?? 0,
            $user->username(),
            $user->email(),
            $user->status(),
            $user->date(),
            $user->profileImage()
        );
    }
}
