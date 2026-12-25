<?php

declare(strict_types=1);

namespace App\Notification\Application\EventListener;

use App\Notification\Domain\Service\EmailTemplateRendererInterface;
use App\Notification\Domain\Service\MailerInterface;
use App\Shared\Domain\Event\AppointmentBookedEvent;

final class SendConfirmationOnAppointmentBooked
{
    public function __construct(
        private readonly EmailTemplateRendererInterface $renderer,
        private readonly MailerInterface $mailer
    ) {
    }

    public function __invoke(AppointmentBookedEvent $event): void
    {
        $body = $this->renderer->render('appointment_mail', [
            '{{ patient_name }}' => $event->patientName,
            '{{ doctor_name }}' => $event->doctorName,
            '{{ hospital_name }}' => $event->hospitalName,
            '{{ hospital_location }}' => $event->hospitalLocation,
            '{{ symptoms }}' => $event->symptoms,
            '{{ appointment_time }}' => $event->appointmentTime,
            '{{ token_number }}' => (string) $event->tokenNumber,
            '{{ appointment_date }}' => $event->appointmentDate,
        ]);

        $event->emailSent = $this->mailer->send(
            $event->patientEmail,
            'Appointment Confirmation - Doctor Appointment System',
            $body
        );
    }
}
