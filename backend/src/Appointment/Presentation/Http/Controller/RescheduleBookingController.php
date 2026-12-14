<?php

declare(strict_types=1);

namespace App\Appointment\Presentation\Http\Controller;

use App\Appointment\Application\Command\RescheduleAppointmentCommand;
use App\Appointment\Domain\Repository\AppointmentRepositoryInterface;
use App\Shared\Application\Bus\CommandBusInterface;
use App\Shared\Infrastructure\Http\JsonRequest;
use App\Shared\Infrastructure\Http\JsonResponse;
use App\Shared\Infrastructure\Http\JwtAuthContext;

final class RescheduleBookingController
{
    public function __construct(
        private readonly CommandBusInterface $commands,
        private readonly AppointmentRepositoryInterface $appointments,
        private readonly JwtAuthContext $auth,
        private readonly JsonRequest $request
    ) {
    }

    /** @param array<string, string> $params */
    public function __invoke(array $params = []): void
    {
        $actor = $this->auth->requireRole('user');
        if ($actor === null) {
            return;
        }

        $bookingId = isset($params['id']) && is_numeric($params['id'])
            ? (int) $params['id']
            : $this->request->int('booking_id');
        $newDate = $this->request->trimmed('new_date');
        $newTime = $this->request->trimmed('new_time');

        if ($bookingId <= 0 || $newDate === '' || $newTime === '') {
            JsonResponse::error('booking_id, new_date, and new_time are required.', 400);
            return;
        }

        if (preg_match('/^\d{4}-\d{2}-\d{2}$/', $newDate) !== 1 || strtotime($newDate) === false) {
            JsonResponse::error('Please provide a valid appointment date (YYYY-MM-DD).', 400);
            return;
        }

        $booking = $this->appointments->findById($bookingId);
        if ($booking === null) {
            JsonResponse::error('Booking not found.', 404);
            return;
        }

        if (strtolower($booking->userEmail()) !== strtolower($actor['email'])) {
            JsonResponse::error('Forbidden: you cannot reschedule another patient’s booking.', 403);
            return;
        }

        $parts = explode('-', $newTime);
        $startTime = trim($parts[0] ?? $newTime);
        $endTime = trim($parts[1] ?? $booking->endTime());
        if (
            $this->appointments->hasOverlappingBooking(
                $booking->doctorId(),
                $booking->hospitalId(),
                $newDate,
                $startTime,
                $endTime
            )
            && !($booking->appointmentDate() === $newDate && $booking->startTime() === $startTime)
        ) {
            JsonResponse::error('This time slot is already booked.', 400);
            return;
        }

        /** @var array{status:string, message:string} $res */
        $res = $this->commands->dispatch(new RescheduleAppointmentCommand(
            $bookingId,
            $newDate,
            $newTime
        ));

        $code = ($res['status'] ?? 'error') === 'success' ? 200 : 400;
        JsonResponse::send($res, $code);
    }
}
