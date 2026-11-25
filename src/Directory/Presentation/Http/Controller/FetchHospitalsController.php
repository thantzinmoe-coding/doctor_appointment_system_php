<?php

declare(strict_types=1);

namespace App\Directory\Presentation\Http\Controller;

use App\Directory\Application\DTO\HospitalSummaryDto;
use App\Directory\Application\Query\SearchHospitalsQuery;
use App\Shared\Application\Bus\QueryBusInterface;

final class FetchHospitalsController
{
    public function __construct(
        private readonly QueryBusInterface $queries
    ) {
    }

    public function __invoke(): void
    {
        $search = isset($_GET['search']) ? (string) $_GET['search'] : '';
        $location = isset($_GET['location']) ? (string) $_GET['location'] : '';
        $specialty = isset($_GET['specialty']) ? (string) $_GET['specialty'] : '';
        $emergency = (isset($_GET['emergency']) && $_GET['emergency'] == 'true') ? 1 : -1;

        /** @var list<HospitalSummaryDto> $list */
        $list = $this->queries->ask(new SearchHospitalsQuery($search, $location, $specialty, $emergency));
        $payload = array_map(static fn (HospitalSummaryDto $h) => [
            'hospital_id' => $h->hospitalId,
            'name' => $h->name,
            'location' => $h->location,
            'specialty' => $h->specialty,
            'contact' => $h->contact,
            'rating' => $h->rating,
            'emergency_services' => $h->emergencyServices,
            'profile_image' => $h->profileImage,
        ], $list);

        echo json_encode($payload);
    }
}
