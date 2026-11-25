<?php

declare(strict_types=1);

namespace App\Notification\Application\EventListener;

use App\Notification\Domain\Service\EmailTemplateRendererInterface;
use App\Notification\Domain\Service\MailerInterface;
use App\Shared\Domain\Event\OtpIssuedEvent;

final class SendOtpEmailOnOtpIssued
{
    public function __construct(
        private readonly EmailTemplateRendererInterface $renderer,
        private readonly MailerInterface $mailer
    ) {
    }

    public function __invoke(OtpIssuedEvent $event): void
    {
        $body = $this->renderer->render('otp_email_template', [
            '{{ OTP }}' => (string) $event->otp,
        ]);

        $event->emailSent = $this->mailer->send(
            $event->recipientEmail,
            'Your OTP for Doctor Appointment System',
            $body
        );
    }
}
