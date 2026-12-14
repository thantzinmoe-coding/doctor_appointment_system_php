<?php

declare(strict_types=1);

namespace Tests\Module;

use App\Directory\Domain\Repository\HospitalRepositoryInterface;
use App\Directory\Infrastructure\Provider\DirectoryServiceProvider;
use App\Emergency\Application\Command\SubmitEmergencyRequestCommand;
use App\Emergency\Application\Query\ListEmergencyRequestsQuery;
use App\Emergency\Application\Query\ListHospitalEmergencyRequestsQuery;
use App\Emergency\Domain\Entity\EmergencyRequest;
use App\Emergency\Domain\Repository\EmergencyRequestRepositoryInterface;
use App\Emergency\Infrastructure\Provider\EmergencyServiceProvider;
use App\Shared\Application\Bus\CommandBusInterface;
use App\Shared\Application\Bus\QueryBusInterface;
use App\Shared\Infrastructure\Http\Kernel;
use RuntimeException;

final class EmergencyModuleTest
{
    public static function run(): int
    {
        $kernel = new Kernel([
            DirectoryServiceProvider::class,
            EmergencyServiceProvider::class,
        ]);
        $container = $kernel->container();

        $hospitalRepo = new class implements HospitalRepositoryInterface {
            public function findAll(): array { return []; }
            public function findById(int $hospitalId): ?\App\Directory\Domain\Entity\Hospital { return null; }
            public function findByIdsOrdered(array $hospitalIds): array { return []; }
            public function findEmergencyEnabled(): array { return []; }
            public function isEmergencyHospital(int $hospitalId): bool { return $hospitalId === 1; }
            public function search(string $search, string $location, string $specialty, int $emergency): array { return []; }
            public function countAll(): int { return 0; }
            public function create(\App\Directory\Domain\Entity\Hospital $hospital): bool { return true; }
            public function update(\App\Directory\Domain\Entity\Hospital $hospital): bool { return true; }
            public function updateProfileImage(int $hospitalId, string $profileImage): bool { return true; }
            public function delete(int $hospitalId): bool { return true; }
        };

        $emergencyRepo = new class implements EmergencyRequestRepositoryInterface {
            /** @var list<EmergencyRequest> */
            private array $items = [];

            public function save(EmergencyRequest $request): bool
            {
                $this->items[] = new EmergencyRequest(
                    count($this->items) + 1,
                    $request->patientName(),
                    $request->symptoms(),
                    $request->hospitalId(),
                    $request->division(),
                    $request->township(),
                    $request->street(),
                    $request->latitude(),
                    $request->longitude(),
                    '2026-11-18 12:00:00'
                );
                return true;
            }

            public function findAll(): array { return $this->items; }

            public function findByHospitalId(int $hospitalId): array
            {
                return array_values(array_filter($this->items, static fn (EmergencyRequest $r) => $r->hospitalId() === $hospitalId));
            }

            public function countAll(): int { return count($this->items); }

            public function countByHospitalId(int $hospitalId): int
            {
                return count($this->findByHospitalId($hospitalId));
            }
        };

        $container->instance(HospitalRepositoryInterface::class, $hospitalRepo);
        $container->instance(EmergencyRequestRepositoryInterface::class, $emergencyRepo);

        /** @var CommandBusInterface $commands */
        $commands = $container->get(CommandBusInterface::class);
        /** @var QueryBusInterface $queries */
        $queries = $container->get(QueryBusInterface::class);

        $bad = $commands->dispatch(new SubmitEmergencyRequestCommand('Bob', 'Fever', 99, 'Yangon', 'Latha', 'St 1', 16.8, 96.1));
        if ($bad['status'] !== 'invalid_hospital') {
            throw new RuntimeException('Expected invalid_hospital rejection');
        }

        $good = $commands->dispatch(new SubmitEmergencyRequestCommand('Alice', 'Chest Pain', 1, 'Yangon', 'Latha', 'St 1', 16.8, 96.1));
        if ($good['status'] !== 'success') {
            throw new RuntimeException('Expected emergency submission success');
        }

        $all = $queries->ask(new ListEmergencyRequestsQuery());
        $byHosp = $queries->ask(new ListHospitalEmergencyRequestsQuery(1));
        if ($all['total'] !== 1 || $byHosp['total'] !== 1) {
            throw new RuntimeException('Expected 1 emergency request');
        }

        return 3;
    }
}
