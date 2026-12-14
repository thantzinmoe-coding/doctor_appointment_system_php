<?php

declare(strict_types=1);

namespace App\Emergency\Presentation\Http\Controller;

use App\Emergency\Application\Command\SubmitEmergencyRequestCommand;
use App\Shared\Application\Bus\CommandBusInterface;
use App\Shared\Infrastructure\Http\JsonRequest;
use App\Shared\Infrastructure\Http\JsonResponse;

final class SubmitEmergencyController
{
    public function __construct(
        private readonly CommandBusInterface $commands,
        private readonly JsonRequest $request
    ) {
    }

    public function __invoke(): void
    {
        $hospitalId = $this->request->nullableInt('hospital_id');
        $lat = $this->request->nullableFloat('latitude');
        $lon = $this->request->nullableFloat('longitude');

        /** @var array{status:string, message:string} $result */
        $result = $this->commands->dispatch(new SubmitEmergencyRequestCommand(
            $this->request->trimmed('patient_name'),
            $this->request->trimmed('symptoms'),
            $hospitalId,
            $this->request->trimmed('division'),
            $this->request->trimmed('township'),
            $this->request->trimmed('street'),
            $lat,
            $lon
        ));

        $code = ($result['status'] ?? 'error') === 'success' ? 201 : 400;
        JsonResponse::send($result, $code);
    }
}
