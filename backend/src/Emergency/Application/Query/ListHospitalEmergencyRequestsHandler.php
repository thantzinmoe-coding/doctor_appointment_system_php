<?php

declare(strict_types=1);

namespace App\Emergency\Application\Query;

use App\Emergency\Application\DTO\EmergencyRequestDto;
use App\Emergency\Domain\Repository\EmergencyRequestRepositoryInterface;

final class ListHospitalEmergencyRequestsHandler
{
    public function __construct(
        private readonly EmergencyRequestRepositoryInterface $repository
    ) {
    }

    /** @return array{total:int, requests:list<EmergencyRequestDto>} */
    public function __invoke(ListHospitalEmergencyRequestsQuery $query): array
    {
        $total = $this->repository->countByHospitalId($query->hospitalId);
        $dtos = [];
        if ($total > 0) {
            foreach ($this->repository->findByHospitalId($query->hospitalId) as $row) {
                $dtos[] = new EmergencyRequestDto(
                    $row->id() ?? 0,
                    $row->patientName(),
                    $row->symptoms(),
                    $row->hospitalId(),
                    $row->division(),
                    $row->township(),
                    $row->street(),
                    $row->latitude() !== null ? (string) $row->latitude() : null,
                    $row->longitude() !== null ? (string) $row->longitude() : null,
                    $row->submittedAt() ?? ''
                );
            }
        }

        return ['total' => $total, 'requests' => $dtos];
    }
}
