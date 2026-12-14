<?php

declare(strict_types=1);

namespace Tests\Module;

use App\Notification\Domain\Service\MailerInterface;
use App\Notification\Infrastructure\Mail\BrevoApiMailer;
use App\Notification\Infrastructure\Mail\PhpMailerMailer;
use App\Notification\Infrastructure\Provider\NotificationServiceProvider;
use App\Shared\Application\Bus\EventBusInterface;
use App\Shared\Domain\Event\AppointmentBookedEvent;
use App\Shared\Domain\Event\OtpIssuedEvent;
use App\Shared\Domain\Event\PatientRegisteredEvent;
use App\Shared\Infrastructure\Http\Kernel;
use RuntimeException;

final class NotificationModuleTest
{
    public static function run(): int
    {
        $kernel = new Kernel([NotificationServiceProvider::class]);
        $container = $kernel->container();

        $sent = [];
        $fakeMailer = new class ($sent) implements MailerInterface {
            /** @var list<array{to:string,subject:string,body:string}> */
            private array $sentRef;

            /** @param list<array{to:string,subject:string,body:string}> $sentRef */
            public function __construct(array &$sentRef)
            {
                $this->sentRef = &$sentRef;
            }

            public function send(string $recipientEmail, string $subject, string $htmlBody): bool
            {
                $this->sentRef[] = [
                    'to' => $recipientEmail,
                    'subject' => $subject,
                    'body' => $htmlBody,
                ];
                return true;
            }
        };

        $container->instance(MailerInterface::class, $fakeMailer);

        /** @var EventBusInterface $events */
        $events = $container->get(EventBusInterface::class);

        $otpEvent = new OtpIssuedEvent('patient@example.com', 654321);
        $events->dispatch($otpEvent);
        if (!$otpEvent->emailSent) {
            throw new RuntimeException('Expected OtpIssuedEvent::emailSent to be true');
        }

        $events->dispatch(new PatientRegisteredEvent('patient@example.com'));

        $apptEvent = new AppointmentBookedEvent(
            'John Doe',
            'patient@example.com',
            'Dr. Smith',
            'Yangon Hospital',
            'Latha',
            'Fever',
            '18 Nov 2026',
            '10AM-12PM',
            4
        );
        $events->dispatch($apptEvent);

        if (count($sent) !== 3) {
            throw new RuntimeException('Expected 3 emails sent');
        }
        if (!str_contains($sent[0]['body'], '654321')) {
            throw new RuntimeException('OTP template substitution failed');
        }
        if ($sent[1]['subject'] !== 'Registration') {
            throw new RuntimeException('Unexpected registration email subject');
        }
        if (!str_contains($sent[2]['body'], 'Dr. Smith') || !str_contains($sent[2]['body'], 'John Doe')) {
            throw new RuntimeException('Appointment confirmation template substitution failed');
        }

        // Verify Brevo API mailer payload formatting & configuration checks
        $unconfiguredBrevo = new BrevoApiMailer('', 'noreply@das.example');
        if ($unconfiguredBrevo->isConfigured()) {
            throw new RuntimeException('BrevoApiMailer without API key must report isConfigured() === false');
        }

        $brevo = new BrevoApiMailer('xkeysib-test-token', 'noreply@das.example', 'DAS Clinic');
        if (!$brevo->isConfigured()) {
            throw new RuntimeException('Configured BrevoApiMailer must report isConfigured() === true');
        }
        $payload = $brevo->buildPayload(' patient@example.com ', 'OTP Code', '<p>123456</p>');
        if (
            ($payload['sender']['email'] ?? '') !== 'noreply@das.example'
            || ($payload['sender']['name'] ?? '') !== 'DAS Clinic'
            || ($payload['to'][0]['email'] ?? '') !== 'patient@example.com'
            || ($payload['subject'] ?? '') !== 'OTP Code'
            || ($payload['htmlContent'] ?? '') !== '<p>123456</p>'
        ) {
            throw new RuntimeException('BrevoApiMailer::buildPayload() produced unexpected structure');
        }

        // Verify NotificationServiceProvider auto-switches between BrevoApiMailer and PhpMailerMailer
        $prevBrevoKey = getenv('BREVO_API_KEY');
        $prevBrevoSender = getenv('BREVO_SENDER_EMAIL');
        try {
            putenv('BREVO_API_KEY=xkeysib-switch-test');
            putenv('BREVO_SENDER_EMAIL=noreply@das.example');
            $brevoKernel = new Kernel([NotificationServiceProvider::class]);
            $resolvedBrevo = $brevoKernel->container()->get(MailerInterface::class);
            if (!($resolvedBrevo instanceof BrevoApiMailer)) {
                throw new RuntimeException('Expected BrevoApiMailer when BREVO_API_KEY is configured');
            }

            putenv('BREVO_API_KEY=');
            $smtpKernel = new Kernel([NotificationServiceProvider::class]);
            $resolvedSmtp = $smtpKernel->container()->get(MailerInterface::class);
            if (!($resolvedSmtp instanceof PhpMailerMailer)) {
                throw new RuntimeException('Expected PhpMailerMailer fallback when BREVO_API_KEY is empty');
            }
        } finally {
            putenv($prevBrevoKey === false ? 'BREVO_API_KEY' : 'BREVO_API_KEY=' . $prevBrevoKey);
            putenv($prevBrevoSender === false ? 'BREVO_SENDER_EMAIL' : 'BREVO_SENDER_EMAIL=' . $prevBrevoSender);
        }

        return 8;
    }
}
