<?php

declare(strict_types=1);

namespace App\Identity\Presentation\Http\Support;

use App\Directory\Application\DTO\DoctorSummaryDto;
use App\Directory\Application\DTO\HospitalSummaryDto;
use App\Directory\Application\Query\GetDoctorByIdQuery;
use App\Directory\Application\Query\GetHospitalByIdQuery;
use App\Identity\Domain\Repository\AdminRepositoryInterface;
use App\Identity\Domain\Repository\UserRepositoryInterface;
use App\Identity\Domain\Service\RefreshTokenStoreInterface;
use App\Shared\Application\Bus\QueryBusInterface;
use App\Shared\Application\Support\MediaUrl;
use App\Shared\Infrastructure\Http\JsonResponse;
use App\Shared\Infrastructure\Http\JwtAuthContext;
use App\Shared\Infrastructure\Http\JwtService;

/**
 * Resolves authenticated actor metadata and issues JWT access/refresh token pairs.
 */
final class AuthResponseBuilder
{
    public function __construct(
        private readonly JwtService $jwt,
        private readonly JwtAuthContext $auth,
        private readonly RefreshTokenStoreInterface $refreshTokens,
        private readonly UserRepositoryInterface $users,
        private readonly AdminRepositoryInterface $admins,
        private readonly QueryBusInterface $queries
    ) {
    }

    /**
     * @return array{actorId:int, role:string, name:string, email:string, hospitalId:?int, profileImage:string}|null
     */
    public function resolveActorProfile(string $role, int $actorId, string $email, ?int $hospitalId = null): ?array
    {
        if ($role === 'user') {
            $user = $this->users->findById($actorId) ?? $this->users->findByEmail($email);
            if ($user === null) {
                return null;
            }

            return [
                'actorId' => $user->userId() ?? $actorId,
                'role' => 'user',
                'name' => $user->username(),
                'email' => $user->email(),
                'hospitalId' => null,
                'profileImage' => MediaUrl::resolve($user->profileImage()),
            ];
        }

        if ($role === 'doctor') {
            /** @var DoctorSummaryDto|null $doc */
            $doc = $this->queries->ask(new GetDoctorByIdQuery($actorId));
            return [
                'actorId' => $actorId,
                'role' => 'doctor',
                'name' => $doc !== null ? $doc->name : $email,
                'email' => $doc !== null && $doc->email !== '' ? $doc->email : $email,
                'hospitalId' => null,
                'profileImage' => MediaUrl::resolve($doc?->profileImage),
            ];
        }

        if (in_array($role, ['hospital', 'system'], true)) {
            $admin = $this->admins->findByEmail($email);
            $resolvedHospitalId = $admin !== null ? $admin->hospitalId() : $hospitalId;
            $avatar = '/uploads/bx-user-circle.svg';
            if ($role === 'hospital' && $resolvedHospitalId !== null && $resolvedHospitalId > 0) {
                /** @var HospitalSummaryDto|null $hosp */
                $hosp = $this->queries->ask(new GetHospitalByIdQuery($resolvedHospitalId));
                $avatar = MediaUrl::resolve($hosp?->profileImage, '/uploads/hospital1.jpg');
            }

            return [
                'actorId' => $admin?->adminId() ?? $actorId,
                'role' => $admin?->role() ?? $role,
                'name' => $admin !== null ? $admin->adminName() : ($role === 'system' ? 'System Admin' : 'Hospital Admin'),
                'email' => $admin !== null ? $admin->email() : $email,
                'hospitalId' => $resolvedHospitalId,
                'profileImage' => $avatar,
            ];
        }

        return null;
    }

    /**
     * @param array{actorId:int, role:string, name:string, email:string, hospitalId:?int, profileImage:string} $profile
     */
    public function respondWithTokens(array $profile, int $statusCode = 200): void
    {
        $claims = [
            'actorId' => $profile['actorId'],
            'role' => $profile['role'],
            'email' => $profile['email'],
            'hospitalId' => $profile['hospitalId'],
        ];

        $accessToken = $this->jwt->issueAccessToken($claims);
        $refresh = $this->jwt->issueRefreshToken($claims);

        $this->refreshTokens->store(
            $refresh['jti'],
            $profile['actorId'],
            $profile['role'],
            $profile['email'],
            $profile['hospitalId'],
            $refresh['ttl']
        );

        $this->auth->setRefreshCookie($refresh['token'], $refresh['ttl']);

        JsonResponse::send([
            'status' => 'success',
            'message' => 'Authenticated successfully.',
            'accessToken' => $accessToken,
            'expiresIn' => $this->jwt->accessTtlSeconds(),
            'user' => $profile,
        ], $statusCode);
    }
}
