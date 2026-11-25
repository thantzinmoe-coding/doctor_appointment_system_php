<?php

declare(strict_types=1);

namespace App\Notification\Infrastructure\Provider;

use App\Notification\Application\EventListener\SendConfirmationOnAppointmentBooked;
use App\Notification\Application\EventListener\SendOtpEmailOnOtpIssued;
use App\Notification\Application\EventListener\SendWelcomeEmailOnPatientRegistered;
use App\Notification\Domain\Service\EmailTemplateRendererInterface;
use App\Notification\Domain\Service\MailerInterface;
use App\Notification\Infrastructure\Mail\BrevoApiMailer;
use App\Notification\Infrastructure\Mail\PhpMailerMailer;
use App\Notification\Infrastructure\Template\HtmlFileTemplateRenderer;
use App\Shared\Application\Bus\CommandBusInterface;
use App\Shared\Application\Bus\EventBusInterface;
use App\Shared\Application\Bus\QueryBusInterface;
use App\Shared\Domain\Event\AppointmentBookedEvent;
use App\Shared\Domain\Event\OtpIssuedEvent;
use App\Shared\Domain\Event\PatientRegisteredEvent;
use App\Shared\Infrastructure\Container\Container;
use App\Shared\Infrastructure\Http\Router;
use App\Shared\Infrastructure\Provider\ServiceProviderInterface;

final class NotificationServiceProvider implements ServiceProviderInterface
{
    public function register(Container $container): void
    {
        $container->singleton(MailerInterface::class, static function (): MailerInterface {
            $brevoKey = getenv('BREVO_API_KEY');
            if (is_string($brevoKey) && trim($brevoKey) !== '') {
                return BrevoApiMailer::fromEnvironment();
            }
            return new PhpMailerMailer();
        });
        $container->singleton(
            EmailTemplateRendererInterface::class,
            static fn () => new HtmlFileTemplateRenderer(__DIR__ . '/../Template')
        );
    }

    public function boot(
        Container $container,
        Router $router,
        CommandBusInterface $commands,
        QueryBusInterface $queries,
        EventBusInterface $events
    ): void {
        $events->subscribe(
            OtpIssuedEvent::class,
            static fn (OtpIssuedEvent $event) => (new SendOtpEmailOnOtpIssued(
                $container->get(EmailTemplateRendererInterface::class),
                $container->get(MailerInterface::class)
            ))($event)
        );

        $events->subscribe(
            PatientRegisteredEvent::class,
            static fn (PatientRegisteredEvent $event) => (new SendWelcomeEmailOnPatientRegistered(
                $container->get(EmailTemplateRendererInterface::class),
                $container->get(MailerInterface::class)
            ))($event)
        );

        $events->subscribe(
            AppointmentBookedEvent::class,
            static fn (AppointmentBookedEvent $event) => (new SendConfirmationOnAppointmentBooked(
                $container->get(EmailTemplateRendererInterface::class),
                $container->get(MailerInterface::class)
            ))($event)
        );
    }
}
