<?php

declare(strict_types=1);

namespace App\Emergency\Application\Query;

use App\Emergency\Application\DTO\EmergencyRequestDto;
use App\Emergency\Domain\Repository\EmergencyRequestRepositoryInterface;

final class ListEmergencyRequestsHandler
{
    public function __construct(
        private readonly EmergencyRequestRepositoryInterface $repository
    ) {
    }

    /** @return array{total:int, requests:list<EmergencyRequestDto>} */
    public function __invoke(ListEmergencyRequestsQuery $query): array
    {
        $total = $this->repository->countAll();
        $dtos = [];
        if ($total > 0) {
            foreach ($this->repository->findAll() as $row) {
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
