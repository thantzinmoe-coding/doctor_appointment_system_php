<?php

declare(strict_types=1);

namespace App\Notification\Application\EventListener;

use App\Notification\Domain\Service\EmailTemplateRendererInterface;
use App\Notification\Domain\Service\MailerInterface;
use App\Shared\Domain\Event\PatientRegisteredEvent;

final class SendWelcomeEmailOnPatientRegistered
{
    public function __construct(
        private readonly EmailTemplateRendererInterface $renderer,
        private readonly MailerInterface $mailer
    ) {
    }

    public function __invoke(PatientRegisteredEvent $event): void
    {
        $body = $this->renderer->render('mail');

        $this->mailer->send(
            $event->recipientEmail,
            'Registration',
            $body
        );
    }
}
