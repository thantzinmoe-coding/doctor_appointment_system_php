<?php

declare(strict_types=1);

namespace App\Directory\Presentation\Http\Controller;

use App\Directory\Application\Command\AddDoctorCommand;
use App\Shared\Application\Bus\CommandBusInterface;
use App\Shared\Infrastructure\Http\JsonRequest;
use App\Shared\Infrastructure\Http\JsonResponse;
use App\Shared\Infrastructure\Http\JwtAuthContext;

final class AddDoctorController
{
    public function __construct(
        private readonly CommandBusInterface $commands,
        private readonly JwtAuthContext $auth,
        private readonly JsonRequest $request
    ) {
    }

    public function __invoke(): void
    {
        $actor = $this->auth->requireRole('hospital', 'system');
        if ($actor === null) {
            return;
        }

        $tmpPath = '';
        $origName = '';
        if (isset($_FILES['profile_image']) && $_FILES['profile_image']['error'] === UPLOAD_ERR_OK) {
            $tmpPath = (string) $_FILES['profile_image']['tmp_name'];
            $origName = (string) $_FILES['profile_image']['name'];
        }

        /** @var array{status:string, message:string} $result */
        $result = $this->commands->dispatch(new AddDoctorCommand(
            $this->request->trimmed('name'),
            $this->request->trimmed('job_type'),
            $this->request->trimmed('email'),
            $this->request->string('password'),
            $this->request->trimmed('credential'),
            $this->request->trimmed('gender'),
            $this->request->float('consultation_fee'),
            $this->request->trimmed('profile'),
            $this->request->trimmed('experience'),
            $tmpPath,
            $origName,
            true
        ));

        $code = ($result['status'] ?? 'error') === 'success' ? 201 : 400;
        JsonResponse::send($result, $code);
    }
}
