<?php

declare(strict_types=1);

namespace Tests\Module;

use App\Directory\Application\Command\AddDoctorCommand;
use App\Directory\Application\Command\UploadDoctorProfileImageCommand;
use App\Directory\Application\Command\UploadHospitalProfileImageCommand;
use App\Directory\Application\Query\GetDoctorByIdQuery;
use App\Directory\Application\Query\GetEmergencyHospitalsQuery;
use App\Directory\Application\Query\GetHospitalByIdQuery;
use App\Directory\Application\Query\LookupDoctorCredentialsByEmailQuery;
use App\Directory\Application\Query\SearchDoctorsQuery;
use App\Directory\Domain\Entity\AvailabilitySlot;
use App\Directory\Domain\Entity\Doctor;
use App\Directory\Domain\Entity\Hospital;
use App\Directory\Domain\Repository\AvailabilityRepositoryInterface;
use App\Directory\Domain\Repository\DoctorRepositoryInterface;
use App\Directory\Domain\Repository\HospitalRepositoryInterface;
use App\Directory\Domain\Service\ProfileImageStorageInterface;
use App\Directory\Infrastructure\Provider\DirectoryServiceProvider;
use App\Shared\Application\Bus\CommandBusInterface;
use App\Shared\Application\Bus\QueryBusInterface;
use App\Shared\Infrastructure\Http\Kernel;
use RuntimeException;

final class DirectoryModuleTest
{
    public static function run(): int
    {
        $kernel = new Kernel([DirectoryServiceProvider::class]);
        $container = $kernel->container();

        $doctorRepo = new class implements DoctorRepositoryInterface {
            /** @var array<int, Doctor> */
            private array $items = [];

            public function __construct()
            {
                $this->items[1] = new Doctor(
                    1,
                    'Dr. Tun Myint',
                    'htunmyint-doctor@gmail.com',
                    password_hash('secret123', PASSWORD_DEFAULT),
                    'General',
                    'MBBS, MD',
                    'Male',
                    30000.0,
                    'Experienced physician',
                    'doctor2-1.jpg',
                    '15'
                );
            }

            public function findById(int $doctorId): ?Doctor { return $this->items[$doctorId] ?? null; }
            public function findByIdsOrdered(array $doctorIds): array { return array_values(array_filter(array_map(fn ($id) => $this->items[$id] ?? null, $doctorIds))); }
            public function findByEmail(string $email): ?Doctor {
                foreach ($this->items as $d) {
                    if ($d->email() === $email) { return $d; }
                }
                return null;
            }
            public function findAll(): array { return array_values($this->items); }
            public function findPaginated(int $limit, int $offset): array { return array_slice(array_values($this->items), $offset, $limit); }
            public function findDistinctJobTypes(): array { return ['General']; }
            public function search(string $search): array {
                return array_values(array_filter($this->items, static fn (Doctor $d) => str_contains(strtolower($d->name()), strtolower($search))));
            }
            public function filter(string $jobType, string $gender): array { return array_values($this->items); }
            public function create(Doctor $doctor): bool {
                $id = count($this->items) + 1;
                $this->items[$id] = new Doctor($id, $doctor->name(), $doctor->email(), $doctor->passwordHash(), $doctor->jobType(), $doctor->credential(), $doctor->gender(), $doctor->consultationFee(), $doctor->profile(), $doctor->profileImage(), $doctor->experience());
                return true;
            }
            public function update(Doctor $doctor): bool {
                if ($doctor->doctorId() !== null) {
                    $this->items[$doctor->doctorId()] = $doctor;
                }
                return true;
            }
            public function updateNameAndJobType(int $doctorId, string $name, string $jobType): bool { return true; }
            public function updateProfile(int $doctorId, string $name, string $jobType, string $gender, string $experience, float $consultationFee): bool { return true; }
            public function updateProfileImage(int $doctorId, string $profileImage): bool
            {
                if (!isset($this->items[$doctorId])) {
                    return false;
                }
                $d = $this->items[$doctorId];
                $this->items[$doctorId] = new Doctor(
                    $d->doctorId(),
                    $d->name(),
                    $d->email(),
                    $d->passwordHash(),
                    $d->jobType(),
                    $d->credential(),
                    $d->gender(),
                    $d->consultationFee(),
                    $d->profile(),
                    $profileImage,
                    $d->experience()
                );
                return true;
            }
            public function delete(int $doctorId): bool { unset($this->items[$doctorId]); return true; }
        };

        $hospitalRepo = new class implements HospitalRepositoryInterface {
            /** @var array<int, Hospital> */
            private array $items = [];

            public function __construct()
            {
                $this->items[1] = new Hospital(1, 'Yangon General', 'Latha', 'General', '09-123', 4.5, 1, 'hospital1.jpg');
                $this->items[2] = new Hospital(2, 'Shwe Gon Daing', 'Bahan', 'Cardio', '09-456', 4.7, 0, 'hospital3.jpg');
            }

            public function findAll(): array { return array_values($this->items); }
            public function findById(int $hospitalId): ?Hospital { return $this->items[$hospitalId] ?? null; }
            public function findByIdsOrdered(array $hospitalIds): array { return array_values(array_filter(array_map(fn ($id) => $this->items[$id] ?? null, $hospitalIds))); }
            public function findEmergencyEnabled(): array { return [$this->items[1]]; }
            public function isEmergencyHospital(int $hospitalId): bool { return ($this->items[$hospitalId] ?? null)?->emergencyServices() === 1; }
            public function search(string $search, string $location, string $specialty, int $emergency): array { return array_values($this->items); }
            public function countAll(): int { return count($this->items); }
            public function create(Hospital $hospital): bool { return true; }
            public function update(Hospital $hospital): bool { return true; }
            public function updateProfileImage(int $hospitalId, string $profileImage): bool
            {
                if (!isset($this->items[$hospitalId])) {
                    return false;
                }
                $h = $this->items[$hospitalId];
                $this->items[$hospitalId] = new Hospital(
                    $h->hospitalId(),
                    $h->name(),
                    $h->location(),
                    $h->specialty(),
                    $h->contact(),
                    $h->rating(),
                    $h->emergencyServices(),
                    $profileImage
                );
                return true;
            }
            public function delete(int $hospitalId): bool { return true; }
        };

        $availabilityRepo = new class implements AvailabilityRepositoryInterface {
            public function findByDoctorId(int $doctorId): array { return [new AvailabilitySlot(1, $doctorId, 1, 'MON', '10AM-12PM')]; }
            public function findByHospitalId(int $hospitalId): array { return []; }
            public function findDaysByDoctorAndHospital(int $doctorId, int $hospitalId): array { return ['MON']; }
            public function findTimesByDoctorHospitalAndDay(int $doctorId, int $hospitalId, string $day): array { return ['10AM-12PM']; }
            public function countDistinctDoctorsAtHospital(int $hospitalId): int { return 1; }
            public function addSlot(int $doctorId, int $hospitalId, string $day, string $time): bool { return true; }
            public function upsertSlot(int $doctorId, int $hospitalId, string $day, string $time): void {}
            public function deleteById(int $id): bool { return true; }
            public function deleteByDoctorId(int $doctorId): bool { return true; }
        };

        $fakeStorage = new class implements ProfileImageStorageInterface {
            /** @var list<string> */
            public array $categories = [];
            public bool $returnCloudinaryUrl = false;

            public function storeUploadedImage(
                string $tmpFilePath,
                string $originalName,
                bool $prefixDasPath = false,
                string $category = 'doctors'
            ): ?string {
                $this->categories[] = $category;
                if ($this->returnCloudinaryUrl) {
                    return 'https://res.cloudinary.com/demo/image/upload/v1/das/' . $category . '/' . $originalName;
                }
                return $prefixDasPath ? ('/DAS/uploads/fake-' . $originalName) : $originalName;
            }
        };

        $container->instance(DoctorRepositoryInterface::class, $doctorRepo);
        $container->instance(HospitalRepositoryInterface::class, $hospitalRepo);
        $container->instance(AvailabilityRepositoryInterface::class, $availabilityRepo);
        $container->instance(ProfileImageStorageInterface::class, $fakeStorage);

        /** @var QueryBusInterface $queries */
        $queries = $container->get(QueryBusInterface::class);
        /** @var CommandBusInterface $commands */
        $commands = $container->get(CommandBusInterface::class);

        $cred = $queries->ask(new LookupDoctorCredentialsByEmailQuery('htunmyint-doctor@gmail.com'));
        if ($cred === null || $cred->doctorId !== 1 || !password_verify('secret123', $cred->passwordHash)) {
            throw new RuntimeException('Doctor credential contract lookup failed');
        }

        $emergencyHospitals = $queries->ask(new GetEmergencyHospitalsQuery());
        if (count($emergencyHospitals) !== 1 || $emergencyHospitals[0]->hospitalId !== 1) {
            throw new RuntimeException('Emergency hospital query failed');
        }

        $res = $commands->dispatch(new AddDoctorCommand(
            'Dr. Aye',
            'Cardio',
            'aye@gmail.com',
            'pw123456',
            'MBBS',
            'Female',
            40000.0,
            'Cardiologist',
            '10',
            '/tmp/fake',
            'aye.jpg',
            true
        ));
        if ($res['status'] !== 'success') {
            throw new RuntimeException('AddDoctorCommand failed');
        }

        $found = $queries->ask(new SearchDoctorsQuery('Aye'));
        if (count($found) !== 1 || $found[0]->profileImage !== '/DAS/uploads/fake-aye.jpg') {
            throw new RuntimeException('Newly added doctor not found via SearchDoctorsQuery');
        }

        $docUpload = $commands->dispatch(new UploadDoctorProfileImageCommand(1, '/tmp/fake-doc', 'portrait.png'));
        $updatedDoctor = $queries->ask(new GetDoctorByIdQuery(1));
        if ($docUpload['status'] !== 'success' || $updatedDoctor === null || $updatedDoctor->profileImage !== 'portrait.png') {
            throw new RuntimeException('UploadDoctorProfileImageCommand failed to persist profile image');
        }

        $hosUpload = $commands->dispatch(new UploadHospitalProfileImageCommand(1, '/tmp/fake-hos', 'clinic.webp'));
        $updatedHospital = $queries->ask(new GetHospitalByIdQuery(1));
        if ($hosUpload['status'] !== 'success' || $updatedHospital === null || $updatedHospital->profileImage !== 'clinic.webp') {
            throw new RuntimeException('UploadHospitalProfileImageCommand failed to persist profile image');
        }

        if ($fakeStorage->categories !== ['doctors', 'doctors', 'hospitals']) {
            throw new RuntimeException('Expected storage categories [doctors, doctors, hospitals], got ' . implode(',', $fakeStorage->categories));
        }

        $fakeStorage->returnCloudinaryUrl = true;
        $cdnUpload = $commands->dispatch(new UploadHospitalProfileImageCommand(1, '/tmp/fake-cdn', 'hero.jpg'));
        $expectedCdnUrl = 'https://res.cloudinary.com/demo/image/upload/v1/das/hospitals/hero.jpg';
        if ($cdnUpload['status'] !== 'success' || ($cdnUpload['imagePath'] ?? '') !== $expectedCdnUrl) {
            throw new RuntimeException('Cloudinary HTTPS URL must be preserved without /DAS/uploads/ prefix');
        }

        $badExt = $commands->dispatch(new UploadDoctorProfileImageCommand(1, '/tmp/fake-bad', 'payload.php'));
        if ($badExt['status'] !== 'error') {
            throw new RuntimeException('Invalid extension must be rejected for profile image upload');
        }

        return 9;
    }
}
