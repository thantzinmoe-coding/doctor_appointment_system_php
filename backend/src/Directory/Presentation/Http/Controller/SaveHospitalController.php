<?php

declare(strict_types=1);

namespace App\Directory\Presentation\Http\Controller;

use App\Directory\Application\Command\SaveHospitalCommand;
use App\Shared\Application\Bus\CommandBusInterface;
use App\Shared\Infrastructure\Http\JsonRequest;
use App\Shared\Infrastructure\Http\JsonResponse;
use App\Shared\Infrastructure\Http\JwtAuthContext;

final class SaveHospitalController
{
    public function __construct(
        private readonly CommandBusInterface $commands,
        private readonly JwtAuthContext $auth,
        private readonly JsonRequest $request
    ) {
    }

    /** @param array<string, string> $params */
    public function __invoke(array $params = []): void
    {
        $actor = $this->auth->requireRole('system');
        if ($actor === null) {
            return;
        }

        $id = isset($params['id']) && is_numeric($params['id'])
            ? (int) $params['id']
            : $this->request->nullableInt('id');

        $name = $this->request->trimmed('name');
        $location = $this->request->trimmed('location');
        if ($name === '' || $location === '') {
            JsonResponse::error('Hospital name and location are required.', 400);
            return;
        }

        $tmpPath = null;
        $origName = null;
        if (isset($_FILES['profile_image']) && $_FILES['profile_image']['error'] === UPLOAD_ERR_OK) {
            $tmpPath = (string) $_FILES['profile_image']['tmp_name'];
            $origName = (string) $_FILES['profile_image']['name'];
        }

        $ok = (bool) $this->commands->dispatch(new SaveHospitalCommand(
            $id,
            $name,
            $location,
            $this->request->has('specialty') ? $this->request->trimmed('specialty') : null,
            $this->request->has('contact') ? $this->request->trimmed('contact') : null,
            $this->request->nullableFloat('rating'),
            $this->request->boolInt('emergency_services'),
            $tmpPath,
            $origName
        ));

        if (!$ok) {
            JsonResponse::error('Failed to save hospital.', 400);
            return;
        }

        JsonResponse::send([
            'status' => 'success',
            'message' => $id !== null ? 'Hospital updated successfully.' : 'Hospital created successfully.',
        ], $id !== null ? 200 : 201);
    }
}
