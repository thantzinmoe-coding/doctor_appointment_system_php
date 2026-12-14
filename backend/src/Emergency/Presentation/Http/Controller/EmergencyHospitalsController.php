<?php

declare(strict_types=1);

namespace App\Emergency\Presentation\Http\Controller;

use App\Directory\Application\DTO\HospitalSummaryDto;
use App\Directory\Application\Query\GetEmergencyHospitalsQuery;
use App\Shared\Application\Bus\QueryBusInterface;
use App\Shared\Application\Support\MediaUrl;
use App\Shared\Infrastructure\Http\JsonResponse;

final class EmergencyHospitalsController
{
    public function __construct(
        private readonly QueryBusInterface $queries
    ) {
    }

    public function __invoke(): void
    {
        /** @var list<HospitalSummaryDto> $hospitals */
        $hospitals = $this->queries->ask(new GetEmergencyHospitalsQuery());

        $payload = array_map(static fn (HospitalSummaryDto $h) => [
            'hospital_id' => $h->hospitalId,
            'name' => $h->name,
            'location' => $h->location,
            'specialty' => $h->specialty,
            'contact' => $h->contact,
            'rating' => $h->rating,
            'profile_image' => MediaUrl::resolve($h->profileImage, '/uploads/hospital1.jpg'),
        ], $hospitals);

        JsonResponse::send([
            'status' => 'success',
            'hospitals' => $payload,
        ]);
    }
}
