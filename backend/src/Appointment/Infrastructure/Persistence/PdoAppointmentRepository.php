<?php

declare(strict_types=1);

namespace App\Appointment\Infrastructure\Persistence;

use App\Appointment\Domain\Entity\Appointment;
use App\Appointment\Domain\Repository\AppointmentRepositoryInterface;
use PDO;

final class PdoAppointmentRepository implements AppointmentRepositoryInterface
{
    public function __construct(
        private readonly PDO $pdo
    ) {
    }

    public function findById(int $id): ?Appointment
    {
        $stmt = $this->pdo->prepare('SELECT * FROM booking WHERE id = :id LIMIT 1');
        $stmt->bindValue(':id', $id, PDO::PARAM_INT);
        $stmt->execute();
        $row = $stmt->fetch(PDO::FETCH_ASSOC);
        return $row !== false ? $this->hydrate($row) : null;
    }

    public function hasOverlappingBooking(int $doctorId, int $hospitalId, string $date, string $startTime, string $endTime): bool
    {
        $stmt = $this->pdo->prepare(
            'SELECT COUNT(*) FROM booking
             WHERE doctor_id = :doctor_id AND hospital_id = :hospital_id AND appointment_date = :date
             AND ((appointment_start_time < :end_time) AND (appointment_end_time > :start_time))'
        );
        $stmt->execute([
            ':doctor_id' => $doctorId,
            ':hospital_id' => $hospitalId,
            ':date' => $date,
            ':end_time' => $endTime,
            ':start_time' => $startTime,
        ]);

        return (int) $stmt->fetchColumn() > 0;
    }

    public function create(Appointment $appointment): ?int
    {
        $stmt = $this->pdo->prepare(
            'INSERT INTO booking (doctor_id, hospital_id, useremail, appointment_date, appointment_start_time, appointment_end_time, patient_name, symptoms, token_number)
             VALUES (:doctor_id, :hospital_id, :useremail, :date, :start_time, :end_time, :patient_name, :symptoms, :token_number)
             RETURNING id'
        );
        $ok = $stmt->execute([
            ':doctor_id' => $appointment->doctorId(),
            ':hospital_id' => $appointment->hospitalId(),
            ':useremail' => $appointment->userEmail(),
            ':date' => $appointment->appointmentDate(),
            ':start_time' => $appointment->startTime(),
            ':end_time' => $appointment->endTime(),
            ':patient_name' => $appointment->patientName(),
            ':symptoms' => $appointment->symptoms(),
            ':token_number' => $appointment->tokenNumber(),
        ]);

        if (!$ok) {
            return null;
        }

        $newId = $stmt->fetchColumn();
        return $newId !== false ? (int) $newId : null;
    }

    public function deleteOwnedByEmail(int $bookingId, string $userEmail): bool
    {
        $stmt = $this->pdo->prepare('DELETE FROM booking WHERE id = :id AND LOWER(useremail) = LOWER(:email)');
        $stmt->execute([':id' => $bookingId, ':email' => $userEmail]);
        return $stmt->rowCount() > 0;
    }

    public function deleteById(int $bookingId): bool
    {
        $stmt = $this->pdo->prepare('DELETE FROM booking WHERE id = :id');
        $stmt->bindValue(':id', $bookingId, PDO::PARAM_INT);
        $stmt->execute();
        return $stmt->rowCount() > 0;
    }

    public function reschedule(int $bookingId, string $newDate, string $newStartTime): bool
    {
        $parts = explode('-', $newStartTime);
        $start = trim($parts[0] ?? $newStartTime);
        $end = trim($parts[1] ?? '');

        if ($end !== '') {
            $stmt = $this->pdo->prepare(
                'UPDATE booking
                 SET appointment_date = :date, appointment_start_time = :start_time, appointment_end_time = :end_time
                 WHERE id = :id'
            );
            $stmt->execute([
                ':date' => $newDate,
                ':start_time' => $start,
                ':end_time' => $end,
                ':id' => $bookingId,
            ]);
        } else {
            $stmt = $this->pdo->prepare('UPDATE booking SET appointment_date = :date, appointment_start_time = :start_time WHERE id = :id');
            $stmt->execute([
                ':date' => $newDate,
                ':start_time' => $start,
                ':id' => $bookingId,
            ]);
        }

        return $stmt->rowCount() > 0;
    }

    public function findTokens(int $doctorId, int $hospitalId): array
    {
        $stmt = $this->pdo->prepare('SELECT token_number FROM booking WHERE doctor_id = :doctor_id AND hospital_id = :hospital_id');
        $stmt->bindValue(':doctor_id', $doctorId, PDO::PARAM_INT);
        $stmt->bindValue(':hospital_id', $hospitalId, PDO::PARAM_INT);
        $stmt->execute();

        $tokens = [];
        foreach ($stmt->fetchAll(PDO::FETCH_ASSOC) as $row) {
            $tokens[] = (int) $row['token_number'];
        }
        return $tokens;
    }

    public function countByDoctorAndHospital(int $doctorId, int $hospitalId): int
    {
        $stmt = $this->pdo->prepare('SELECT COUNT(*) AS total FROM booking WHERE doctor_id = ? AND hospital_id = ?');
        $stmt->bindValue(1, $doctorId, PDO::PARAM_INT);
        $stmt->bindValue(2, $hospitalId, PDO::PARAM_INT);
        $stmt->execute();
        $row = $stmt->fetch(PDO::FETCH_ASSOC);
        return (int) ($row['total'] ?? 0);
    }

    public function countByDoctorId(int $doctorId): int
    {
        $stmt = $this->pdo->prepare('SELECT COUNT(*) AS total FROM booking WHERE doctor_id = ?');
        $stmt->bindValue(1, $doctorId, PDO::PARAM_INT);
        $stmt->execute();
        $row = $stmt->fetch(PDO::FETCH_ASSOC);
        return (int) ($row['total'] ?? 0);
    }

    public function countByHospitalId(int $hospitalId): int
    {
        $stmt = $this->pdo->prepare('SELECT COUNT(*) AS total_appointments FROM booking WHERE hospital_id = ?');
        $stmt->bindValue(1, $hospitalId, PDO::PARAM_INT);
        $stmt->execute();
        $row = $stmt->fetch(PDO::FETCH_ASSOC);
        return (int) ($row['total_appointments'] ?? 0);
    }

    public function findBookedDates(int $doctorId, int $hospitalId): array
    {
        $stmt = $this->pdo->prepare('SELECT appointment_date FROM booking WHERE doctor_id = :doctor_id AND hospital_id = :hospital_id');
        $stmt->bindValue(':doctor_id', $doctorId, PDO::PARAM_INT);
        $stmt->bindValue(':hospital_id', $hospitalId, PDO::PARAM_INT);
        $stmt->execute();

        $dates = [];
        foreach ($stmt->fetchAll(PDO::FETCH_ASSOC) as $row) {
            $dates[] = (string) $row['appointment_date'];
        }
        return $dates;
    }

    public function findByUserEmailDesc(string $userEmail): array
    {
        $stmt = $this->pdo->prepare('SELECT * FROM booking WHERE LOWER(useremail) = LOWER(:email) ORDER BY appointment_date DESC');
        $stmt->bindValue(':email', $userEmail, PDO::PARAM_STR);
        $stmt->execute();
        return $this->hydrateMany($stmt->fetchAll(PDO::FETCH_ASSOC));
    }

    public function findByDoctorId(int $doctorId): array
    {
        $stmt = $this->pdo->prepare('SELECT * FROM booking WHERE doctor_id = :doctor_id ORDER BY appointment_date DESC, appointment_start_time ASC');
        $stmt->bindValue(':doctor_id', $doctorId, PDO::PARAM_INT);
        $stmt->execute();
        return $this->hydrateMany($stmt->fetchAll(PDO::FETCH_ASSOC));
    }

    public function findByDoctorIdOrdered(int $doctorId): array
    {
        $stmt = $this->pdo->prepare('SELECT * FROM booking WHERE doctor_id = :doctor_id ORDER BY appointment_date DESC, appointment_start_time ASC');
        $stmt->bindValue(':doctor_id', $doctorId, PDO::PARAM_INT);
        $stmt->execute();
        return $this->hydrateMany($stmt->fetchAll(PDO::FETCH_ASSOC));
    }

    public function findByHospitalAndDoctor(int $hospitalId, int $doctorId): array
    {
        $stmt = $this->pdo->prepare('SELECT * FROM booking WHERE hospital_id = :hospital_id AND doctor_id = :doctor_id');
        $stmt->bindValue(':hospital_id', $hospitalId, PDO::PARAM_INT);
        $stmt->bindValue(':doctor_id', $doctorId, PDO::PARAM_INT);
        $stmt->execute();
        return $this->hydrateMany($stmt->fetchAll(PDO::FETCH_ASSOC));
    }

    public function updateUserEmail(string $oldEmail, string $newEmail): void
    {
        $stmt = $this->pdo->prepare('UPDATE booking SET useremail = :new_email WHERE LOWER(useremail) = LOWER(:old_email)');
        $stmt->execute([
            ':new_email' => $newEmail,
            ':old_email' => $oldEmail,
        ]);
    }

    /** @param list<array<string, mixed>> $rows
     *  @return list<Appointment> */
    private function hydrateMany(array $rows): array
    {
        $items = [];
        foreach ($rows as $row) {
            $items[] = $this->hydrate($row);
        }
        return $items;
    }

    /** @param array<string, mixed> $row */
    private function hydrate(array $row): Appointment
    {
        return new Appointment(
            isset($row['id']) ? (int) $row['id'] : null,
            (int) ($row['doctor_id'] ?? 0),
            (int) ($row['hospital_id'] ?? 0),
            (string) ($row['useremail'] ?? ''),
            (string) ($row['appointment_date'] ?? ''),
            (string) ($row['appointment_start_time'] ?? ''),
            (string) ($row['appointment_end_time'] ?? ''),
            (string) ($row['patient_name'] ?? ''),
            (string) ($row['symptoms'] ?? ''),
            (int) ($row['token_number'] ?? 0)
        );
    }
}
