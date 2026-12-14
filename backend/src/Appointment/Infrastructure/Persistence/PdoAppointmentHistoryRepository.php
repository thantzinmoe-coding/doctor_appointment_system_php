<?php

declare(strict_types=1);

namespace App\Appointment\Infrastructure\Persistence;

use App\Appointment\Domain\Entity\CompletedAppointment;
use App\Appointment\Domain\Repository\AppointmentHistoryRepositoryInterface;
use PDO;

final class PdoAppointmentHistoryRepository implements AppointmentHistoryRepositoryInterface
{
    public function __construct(
        private readonly PDO $pdo
    ) {
    }

    public function save(CompletedAppointment $record): bool
    {
        $stmt = $this->pdo->prepare(
            'INSERT INTO patients (doctor_id, patient_name, useremail, appointment_date, appointment_start_time, appointment_end_time, hospital_id, symptoms)
             VALUES (:doctor_id, :patient_name, :useremail, :appointment_date, :appointment_start_time, :appointment_end_time, :hospital_id, :symptoms)'
        );
        return $stmt->execute([
            ':doctor_id' => $record->doctorId(),
            ':patient_name' => $record->patientName(),
            ':useremail' => $record->userEmail(),
            ':appointment_date' => $record->appointmentDate(),
            ':appointment_start_time' => $record->startTime(),
            ':appointment_end_time' => $record->endTime(),
            ':hospital_id' => $record->hospitalId(),
            ':symptoms' => $record->symptoms(),
        ]);
    }

    public function findByDoctorId(int $doctorId): array
    {
        $stmt = $this->pdo->prepare('SELECT * FROM patients WHERE doctor_id = :doctor_id');
        $stmt->bindValue(':doctor_id', $doctorId, PDO::PARAM_INT);
        $stmt->execute();

        $items = [];
        foreach ($stmt->fetchAll(PDO::FETCH_ASSOC) as $row) {
            $items[] = new CompletedAppointment(
                isset($row['id']) ? (int) $row['id'] : null,
                (int) ($row['doctor_id'] ?? 0),
                (int) ($row['hospital_id'] ?? 0),
                (string) ($row['useremail'] ?? ''),
                (string) ($row['appointment_date'] ?? ''),
                (string) ($row['appointment_start_time'] ?? ''),
                (string) ($row['appointment_end_time'] ?? ''),
                (string) ($row['patient_name'] ?? ''),
                (string) ($row['symptoms'] ?? '')
            );
        }
        return $items;
    }

    public function updateUserEmail(string $oldEmail, string $newEmail): void
    {
        $stmt = $this->pdo->prepare('UPDATE patients SET useremail = :new_email WHERE LOWER(useremail) = LOWER(:old_email)');
        $stmt->execute([
            ':new_email' => $newEmail,
            ':old_email' => $oldEmail,
        ]);
    }
}
