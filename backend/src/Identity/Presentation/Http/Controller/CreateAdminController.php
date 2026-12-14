<?php

declare(strict_types=1);

namespace App\Identity\Presentation\Http\Controller;

use App\Identity\Application\Command\CreateAdminCommand;
use App\Shared\Application\Bus\CommandBusInterface;
use App\Shared\Infrastructure\Http\JsonRequest;
use App\Shared\Infrastructure\Http\JsonResponse;
use App\Shared\Infrastructure\Http\JwtAuthContext;

final class CreateAdminController
{
    public function __construct(
        private readonly CommandBusInterface $commands,
        private readonly JwtAuthContext $auth,
        private readonly JsonRequest $request
    ) {
    }

    public function __invoke(): void
    {
        $actor = $this->auth->requireRole('system');
        if ($actor === null) {
            return;
        }

        $hospitalId = $this->request->nullableInt('hospitalId') ?? $this->request->nullableInt('hospitalID');

        /** @var array{status:string, message:string} $res */
        $res = $this->commands->dispatch(new CreateAdminCommand(
            $this->request->trimmed('name'),
            $this->request->trimmed('email'),
            $this->request->string('password'),
            $hospitalId,
            $this->request->trimmed('role')
        ));

        $code = ($res['status'] ?? 'error') === 'success' ? 201 : 400;
        JsonResponse::send($res, $code);
    }
}
