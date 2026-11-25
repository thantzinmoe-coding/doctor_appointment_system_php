<?php

declare(strict_types=1);

namespace App\Appointment\Application\EventListener;

use App\Appointment\Domain\Repository\AppointmentHistoryRepositoryInterface;
use App\Appointment\Domain\Repository\AppointmentRepositoryInterface;
use App\Shared\Domain\Event\UserEmailChangedEvent;

/**
 * Keeps patient booking and consultation history records synchronized when a user changes their verified email.
 */
final class SyncAppointmentEmailOnUserEmailChanged
{
    public function __construct(
        private readonly AppointmentRepositoryInterface $appointments,
        private readonly AppointmentHistoryRepositoryInterface $history
    ) {
    }

    public function __invoke(UserEmailChangedEvent $event): void
    {
        $this->appointments->updateUserEmail($event->oldEmail, $event->newEmail);
        $this->history->updateUserEmail($event->oldEmail, $event->newEmail);
    }
}
