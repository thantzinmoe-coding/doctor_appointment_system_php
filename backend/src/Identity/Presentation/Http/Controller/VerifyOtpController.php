<?php

declare(strict_types=1);

namespace App\Identity\Presentation\Http\Controller;

use App\Identity\Application\Command\VerifyOtpCommand;
use App\Identity\Domain\Repository\UserRepositoryInterface;
use App\Identity\Presentation\Http\Support\AuthResponseBuilder;
use App\Shared\Application\Bus\CommandBusInterface;
use App\Shared\Infrastructure\Http\JsonRequest;
use App\Shared\Infrastructure\Http\JsonResponse;

final class VerifyOtpController
{
    public function __construct(
        private readonly CommandBusInterface $commands,
        private readonly JsonRequest $request,
        private readonly UserRepositoryInterface $users,
        private readonly AuthResponseBuilder $authResponse
    ) {
    }

    public function __invoke(): void
    {
        $email = $this->request->trimmed('email');
        $otp = $this->request->int('otp');
        $content = $this->request->trimmed('content', 'register');

        /** @var array{status:string, message:string} $res */
        $res = $this->commands->dispatch(new VerifyOtpCommand($email, $otp, $content));
        if (($res['status'] ?? 'error') !== 'success') {
            JsonResponse::error($res['message'] ?? 'Invalid OTP!', 400);
            return;
        }

        if ($content === 'forget') {
            JsonResponse::send([
                'status' => 'success',
                'message' => $res['message'],
                'content' => 'forget',
                'email' => $email,
            ]);
            return;
        }

        $user = $this->users->findByEmail($email);
        if ($user !== null && $user->userId() !== null) {
            $profile = $this->authResponse->resolveActorProfile('user', $user->userId(), $user->email());
            if ($profile !== null) {
                $this->authResponse->respondWithTokens($profile);
                return;
            }
        }

        JsonResponse::send([
            'status' => 'success',
            'message' => $res['message'],
            'content' => 'register',
        ]);
    }
}
