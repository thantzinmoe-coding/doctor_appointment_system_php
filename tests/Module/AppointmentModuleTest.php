<?php

declare(strict_types=1);

namespace Tests\Module;

use App\Appointment\Application\Command\BookAppointmentCommand;
use App\Appointment\Application\Command\CompleteAppointmentCommand;
use App\Appointment\Application\Query\ListDoctorHistoryQuery;
use App\Appointment\Application\Query\ListPatientAppointmentsQuery;
use App\Appointment\Domain\Entity\Appointment;
use App\Appointment\Domain\Entity\CompletedAppointment;
use App\Appointment\Domain\Repository\AppointmentHistoryRepositoryInterface;
use App\Appointment\Domain\Repository\AppointmentRepositoryInterface;
use App\Appointment\Infrastructure\Provider\AppointmentServiceProvider;
use App\Directory\Domain\Entity\Doctor;
use App\Directory\Domain\Entity\Hospital;
use App\Directory\Domain\Repository\DoctorRepositoryInterface;
use App\Directory\Domain\Repository\HospitalRepositoryInterface;
use App\Directory\Infrastructure\Provider\DirectoryServiceProvider;
use App\Notification\Domain\Service\MailerInterface;
use App\Notification\Infrastructure\Provider\NotificationServiceProvider;
use App\Shared\Application\Bus\CommandBusInterface;
use App\Shared\Application\Bus\QueryBusInterface;
use App\Shared\Infrastructure\Http\Kernel;
use RuntimeException;

final class AppointmentModuleTest
{
    public static function run(): int
    {
        $kernel = new Kernel([
            NotificationServiceProvider::class,
            DirectoryServiceProvider::class,
            AppointmentServiceProvider::class,
        ]);
        $container = $kernel->container();

        $apptRepo = new class implements AppointmentRepositoryInterface {
            /** @var array<int, Appointment> */
            private array $items = [];

            public function findById(int $id): ?Appointment { return $this->items[$id] ?? null; }
            public function hasOverlappingBooking(int $doctorId, int $hospitalId, string $date, string $startTime, string $endTime): bool
            {
                foreach ($this->items as $a) {
                    if ($a->doctorId() === $doctorId && $a->hospitalId() === $hospitalId && $a->appointmentDate() === $date) {
                        if ($a->startTime() < $endTime && $a->endTime() > $startTime) { return true; }
                    }
                }
                return false;
            }
            public function create(Appointment $appointment): ?int
            {
                $id = count($this->items) + 1;
                $this->items[$id] = new Appointment(
                    $id,
                    $appointment->doctorId(),
                    $appointment->hospitalId(),
                    $appointment->userEmail(),
                    $appointment->appointmentDate(),
                    $appointment->startTime(),
                    $appointment->endTime(),
                    $appointment->patientName(),
                    $appointment->symptoms(),
                    $appointment->tokenNumber()
                );
                return $id;
            }
            public function deleteOwnedByEmail(int $bookingId, string $userEmail): bool { unset($this->items[$bookingId]); return true; }
            public function deleteById(int $bookingId): bool { unset($this->items[$bookingId]); return true; }
            public function reschedule(int $bookingId, string $newDate, string $newStartTime): bool { return true; }
            public function findTokens(int $doctorId, int $hospitalId): array { return []; }
            public function countByDoctorAndHospital(int $doctorId, int $hospitalId): int { return 0; }
            public function countByDoctorId(int $doctorId): int { return count($this->items); }
            public function countByHospitalId(int $hospitalId): int { return count($this->items); }
            public function findBookedDates(int $doctorId, int $hospitalId): array { return []; }
            public function findByUserEmailDesc(string $userEmail): array { return array_values($this->items); }
            public function findByDoctorId(int $doctorId): array { return array_values($this->items); }
            public function findByDoctorIdOrdered(int $doctorId): array { return array_values($this->items); }
            public function findByHospitalAndDoctor(int $hospitalId, int $doctorId): array { return array_values($this->items); }
            public function updateUserEmail(string $oldEmail, string $newEmail): void {}
        };

        $historyRepo = new class implements AppointmentHistoryRepositoryInterface {
            /** @var list<CompletedAppointment> */
            private array $records = [];

            public function save(CompletedAppointment $record): bool
            {
                $this->records[] = new CompletedAppointment(
                    count($this->records) + 1,
                    $record->doctorId(),
                    $record->hospitalId(),
                    $record->userEmail(),
                    $record->appointmentDate(),
                    $record->startTime(),
                    $record->endTime(),
                    $record->patientName(),
                    $record->symptoms()
                );
                return true;
            }
            public function findByDoctorId(int $doctorId): array { return $this->records; }
            public function updateUserEmail(string $oldEmail, string $newEmail): void {}
        };

        $doctorRepo = new class implements DoctorRepositoryInterface {
            public function findById(int $doctorId): ?Doctor { return new Doctor($doctorId, 'Dr. Smith', 's@d.local', 'h', 'Cardio', 'MBBS', 'Male', 30000.0, 'P', 'i.jpg', '5'); }
            public function findByIdsOrdered(array $doctorIds): array { return [$this->findById(1)]; }
            public function findByEmail(string $email): ?Doctor { return null; }
            public function findAll(): array { return []; }
            public function findPaginated(int $limit, int $offset): array { return []; }
            public function findDistinctJobTypes(): array { return []; }
            public function search(string $search): array { return []; }
            public function filter(string $jobType, string $gender): array { return []; }
            public function create(Doctor $doctor): bool { return true; }
            public function update(Doctor $doctor): bool { return true; }
            public function updateNameAndJobType(int $doctorId, string $name, string $jobType): bool { return true; }
            public function updateProfile(int $doctorId, string $name, string $jobType, string $gender, string $experience, float $consultationFee): bool { return true; }
            public function updateProfileImage(int $doctorId, string $profileImage): bool { return true; }
            public function delete(int $doctorId): bool { return true; }
        };

        $hospitalRepo = new class implements HospitalRepositoryInterface {
            public function findAll(): array { return []; }
            public function findById(int $hospitalId): ?Hospital { return new Hospital($hospitalId, 'Yangon General', 'Latha', 'General', '09', 4.5, 1, 'h1.jpg'); }
            public function findByIdsOrdered(array $hospitalIds): array { return [$this->findById(2)]; }
            public function findEmergencyEnabled(): array { return []; }
            public function isEmergencyHospital(int $hospitalId): bool { return true; }
            public function search(string $search, string $location, string $specialty, int $emergency): array { return []; }
            public function countAll(): int { return 1; }
            public function create(Hospital $hospital): bool { return true; }
            public function update(Hospital $hospital): bool { return true; }
            public function updateProfileImage(int $hospitalId, string $profileImage): bool { return true; }
            public function delete(int $hospitalId): bool { return true; }
        };

        $sentCount = 0;
        $fakeMailer = new class ($sentCount) implements MailerInterface {
            private int $countRef;
            public function __construct(int &$countRef) { $this->countRef = &$countRef; }
            public function send(string $recipientEmail, string $subject, string $htmlBody): bool { $this->countRef++; return true; }
        };

        $container->instance(AppointmentRepositoryInterface::class, $apptRepo);
        $container->instance(AppointmentHistoryRepositoryInterface::class, $historyRepo);
        $container->instance(DoctorRepositoryInterface::class, $doctorRepo);
        $container->instance(HospitalRepositoryInterface::class, $hospitalRepo);
        $container->instance(MailerInterface::class, $fakeMailer);

        /** @var CommandBusInterface $commands */
        $commands = $container->get(CommandBusInterface::class);
        /** @var QueryBusInterface $queries */
        $queries = $container->get(QueryBusInterface::class);

        $booked = $commands->dispatch(new BookAppointmentCommand(1, 2, 'alice@example.com', '2026-11-20', '10AM-12PM', 'Alice', 'Fever', 1));
        if (!isset($booked['message']) || $sentCount !== 1) {
            throw new RuntimeException('Booking + AppointmentBookedEvent confirmation email failed');
        }

        // Overlapping booking rejected
        $overlap = $commands->dispatch(new BookAppointmentCommand(1, 2, 'bob@example.com', '2026-11-20', '10AM-12PM', 'Bob', 'Cough', 2));
        if (!isset($overlap['error'])) {
            throw new RuntimeException('Expected overlapping booking rejection');
        }

        // Cross-module DTO assembly for view_appointment
        $list = $queries->ask(new ListPatientAppointmentsQuery('alice@example.com'));
        if (count($list) !== 1 || $list[0]->doctorName !== 'Dr. Smith' || $list[0]->hospitalName !== 'Yangon General') {
            throw new RuntimeException('Strict contract resolution for patient appointments failed');
        }

        // Complete appointment -> moves to history
        $done = $commands->dispatch(new CompleteAppointmentCommand(1));
        $history = $queries->ask(new ListDoctorHistoryQuery(1));
        if ($done['status'] !== 'success' || count($history) !== 1 || $history[0]->hospitalName !== 'Yangon General') {
            throw new RuntimeException('CompleteAppointment + ListDoctorHistory failed');
        }

        return 4;
    }
}
