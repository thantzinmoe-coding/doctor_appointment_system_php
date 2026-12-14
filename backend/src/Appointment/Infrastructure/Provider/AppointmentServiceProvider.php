<?php

declare(strict_types=1);

namespace App\Appointment\Infrastructure\Provider;

use App\Appointment\Application\Command\BookAppointmentCommand;
use App\Appointment\Application\Command\BookAppointmentHandler;
use App\Appointment\Application\Command\CancelAppointmentCommand;
use App\Appointment\Application\Command\CancelAppointmentHandler;
use App\Appointment\Application\Command\CompleteAppointmentCommand;
use App\Appointment\Application\Command\CompleteAppointmentHandler;
use App\Appointment\Application\Command\RescheduleAppointmentCommand;
use App\Appointment\Application\Command\RescheduleAppointmentHandler;
use App\Appointment\Application\EventListener\SyncAppointmentEmailOnUserEmailChanged;
use App\Appointment\Application\Query\CountAppointmentsHandler;
use App\Appointment\Application\Query\CountAppointmentsQuery;
use App\Appointment\Application\Query\CountDoctorAppointmentsHandler;
use App\Appointment\Application\Query\CountDoctorAppointmentsQuery;
use App\Appointment\Application\Query\GetBookedDatesHandler;
use App\Appointment\Application\Query\GetBookedDatesQuery;
use App\Appointment\Application\Query\GetDoctorBookingPageDataHandler;
use App\Appointment\Application\Query\GetDoctorBookingPageDataQuery;
use App\Appointment\Application\Query\GetDoctorDashboardDataHandler;
use App\Appointment\Application\Query\GetDoctorDashboardDataQuery;
use App\Appointment\Application\Query\GetHospitalAppointmentsCountHandler;
use App\Appointment\Application\Query\GetHospitalAppointmentsCountQuery;
use App\Appointment\Application\Query\GetHospitalBookingPageDataHandler;
use App\Appointment\Application\Query\GetHospitalBookingPageDataQuery;
use App\Appointment\Application\Query\GetIssuedTokensHandler;
use App\Appointment\Application\Query\GetIssuedTokensQuery;
use App\Appointment\Application\Query\ListDoctorAppointmentsForHospitalAdminHandler;
use App\Appointment\Application\Query\ListDoctorAppointmentsForHospitalAdminQuery;
use App\Appointment\Application\Query\ListDoctorHistoryHandler;
use App\Appointment\Application\Query\ListDoctorHistoryQuery;
use App\Appointment\Application\Query\ListHospitalDoctorAppointmentsHandler;
use App\Appointment\Application\Query\ListHospitalDoctorAppointmentsQuery;
use App\Appointment\Application\Query\ListPatientAppointmentsHandler;
use App\Appointment\Application\Query\ListPatientAppointmentsQuery;
use App\Appointment\Domain\Repository\AppointmentHistoryRepositoryInterface;
use App\Appointment\Domain\Repository\AppointmentRepositoryInterface;
use App\Appointment\Infrastructure\Persistence\PdoAppointmentHistoryRepository;
use App\Appointment\Infrastructure\Persistence\PdoAppointmentRepository;
use App\Appointment\Presentation\Http\Controller\BookAppointmentController;
use App\Appointment\Presentation\Http\Controller\BookDoctorPageController;
use App\Appointment\Presentation\Http\Controller\BookHospitalPageController;
use App\Appointment\Presentation\Http\Controller\CancelBookingController;
use App\Appointment\Presentation\Http\Controller\CompleteAppointmentController;
use App\Appointment\Presentation\Http\Controller\CountBookingRowController;
use App\Appointment\Presentation\Http\Controller\DoctorDashboardController;
use App\Appointment\Presentation\Http\Controller\FetchAppointmentsController;
use App\Appointment\Presentation\Http\Controller\FetchBookedDatesController;
use App\Appointment\Presentation\Http\Controller\FetchHistoryController;
use App\Appointment\Presentation\Http\Controller\GetTokenNumberController;
use App\Appointment\Presentation\Http\Controller\HospitalAdminViewAppointmentsController;
use App\Appointment\Presentation\Http\Controller\MyAppointmentsPageController;
use App\Appointment\Presentation\Http\Controller\RescheduleBookingController;
use App\Shared\Application\Bus\CommandBusInterface;
use App\Shared\Application\Bus\EventBusInterface;
use App\Shared\Application\Bus\QueryBusInterface;
use App\Shared\Domain\Event\UserEmailChangedEvent;
use App\Shared\Infrastructure\Container\Container;
use App\Shared\Infrastructure\Http\JsonRequest;
use App\Shared\Infrastructure\Http\JwtAuthContext;
use App\Shared\Infrastructure\Http\Router;
use App\Shared\Infrastructure\Persistence\PdoConnectionFactory;
use App\Shared\Infrastructure\Provider\ServiceProviderInterface;

final class AppointmentServiceProvider implements ServiceProviderInterface
{
    public function register(Container $container): void
    {
        $container->singleton(
            AppointmentRepositoryInterface::class,
            static fn (Container $c) => new PdoAppointmentRepository(
                $c->get(PdoConnectionFactory::class)->defaultConnection()
            )
        );

        $container->singleton(
            AppointmentHistoryRepositoryInterface::class,
            static fn (Container $c) => new PdoAppointmentHistoryRepository(
                $c->get(PdoConnectionFactory::class)->defaultConnection()
            )
        );

        $container->singleton(BookDoctorPageController::class, static fn (Container $c) => new BookDoctorPageController($c->get(QueryBusInterface::class), $c->get(JwtAuthContext::class)));
        $container->singleton(BookHospitalPageController::class, static fn (Container $c) => new BookHospitalPageController($c->get(QueryBusInterface::class), $c->get(JwtAuthContext::class)));
        $container->singleton(BookAppointmentController::class, static fn (Container $c) => new BookAppointmentController($c->get(CommandBusInterface::class), $c->get(JwtAuthContext::class), $c->get(JsonRequest::class)));
        $container->singleton(CancelBookingController::class, static fn (Container $c) => new CancelBookingController($c->get(CommandBusInterface::class), $c->get(JwtAuthContext::class), $c->get(JsonRequest::class)));
        $container->singleton(RescheduleBookingController::class, static fn (Container $c) => new RescheduleBookingController($c->get(CommandBusInterface::class), $c->get(AppointmentRepositoryInterface::class), $c->get(JwtAuthContext::class), $c->get(JsonRequest::class)));
        $container->singleton(GetTokenNumberController::class, static fn (Container $c) => new GetTokenNumberController($c->get(QueryBusInterface::class), $c->get(JsonRequest::class)));
        $container->singleton(CountBookingRowController::class, static fn (Container $c) => new CountBookingRowController($c->get(QueryBusInterface::class), $c->get(JsonRequest::class)));
        $container->singleton(FetchBookedDatesController::class, static fn (Container $c) => new FetchBookedDatesController($c->get(QueryBusInterface::class), $c->get(JsonRequest::class)));
        $container->singleton(MyAppointmentsPageController::class, static fn (Container $c) => new MyAppointmentsPageController($c->get(QueryBusInterface::class), $c->get(JwtAuthContext::class)));
        $container->singleton(DoctorDashboardController::class, static fn (Container $c) => new DoctorDashboardController($c->get(QueryBusInterface::class), $c->get(JwtAuthContext::class)));
        $container->singleton(FetchAppointmentsController::class, static fn (Container $c) => new FetchAppointmentsController($c->get(QueryBusInterface::class), $c->get(JwtAuthContext::class), $c->get(JsonRequest::class)));
        $container->singleton(FetchHistoryController::class, static fn (Container $c) => new FetchHistoryController($c->get(QueryBusInterface::class), $c->get(JwtAuthContext::class)));
        $container->singleton(CompleteAppointmentController::class, static fn (Container $c) => new CompleteAppointmentController($c->get(CommandBusInterface::class), $c->get(AppointmentRepositoryInterface::class), $c->get(JwtAuthContext::class), $c->get(JsonRequest::class)));
        $container->singleton(HospitalAdminViewAppointmentsController::class, static fn (Container $c) => new HospitalAdminViewAppointmentsController($c->get(QueryBusInterface::class), $c->get(JwtAuthContext::class)));
    }

    public function boot(
        Container $container,
        Router $router,
        CommandBusInterface $commands,
        QueryBusInterface $queries,
        EventBusInterface $events
    ): void {
        $commands->register(BookAppointmentCommand::class, static fn (BookAppointmentCommand $cmd) => (new BookAppointmentHandler($container->get(AppointmentRepositoryInterface::class), $queries, $events))($cmd));
        $commands->register(CancelAppointmentCommand::class, static fn (CancelAppointmentCommand $cmd) => (new CancelAppointmentHandler($container->get(AppointmentRepositoryInterface::class)))($cmd));
        $commands->register(RescheduleAppointmentCommand::class, static fn (RescheduleAppointmentCommand $cmd) => (new RescheduleAppointmentHandler($container->get(AppointmentRepositoryInterface::class)))($cmd));
        $commands->register(CompleteAppointmentCommand::class, static fn (CompleteAppointmentCommand $cmd) => (new CompleteAppointmentHandler($container->get(AppointmentRepositoryInterface::class), $container->get(AppointmentHistoryRepositoryInterface::class)))($cmd));

        $queries->register(GetIssuedTokensQuery::class, static fn (GetIssuedTokensQuery $q) => (new GetIssuedTokensHandler($container->get(AppointmentRepositoryInterface::class)))($q));
        $queries->register(CountAppointmentsQuery::class, static fn (CountAppointmentsQuery $q) => (new CountAppointmentsHandler($container->get(AppointmentRepositoryInterface::class)))($q));
        $queries->register(CountDoctorAppointmentsQuery::class, static fn (CountDoctorAppointmentsQuery $q) => (new CountDoctorAppointmentsHandler($container->get(AppointmentRepositoryInterface::class)))($q));
        $queries->register(GetHospitalAppointmentsCountQuery::class, static fn (GetHospitalAppointmentsCountQuery $q) => (new GetHospitalAppointmentsCountHandler($container->get(AppointmentRepositoryInterface::class)))($q));
        $queries->register(GetBookedDatesQuery::class, static fn (GetBookedDatesQuery $q) => (new GetBookedDatesHandler($container->get(AppointmentRepositoryInterface::class)))($q));
        $queries->register(ListPatientAppointmentsQuery::class, static fn (ListPatientAppointmentsQuery $q) => (new ListPatientAppointmentsHandler($container->get(AppointmentRepositoryInterface::class), $queries))($q));
        $queries->register(ListDoctorHistoryQuery::class, static fn (ListDoctorHistoryQuery $q) => (new ListDoctorHistoryHandler($container->get(AppointmentHistoryRepositoryInterface::class), $queries))($q));
        $queries->register(ListHospitalDoctorAppointmentsQuery::class, static fn (ListHospitalDoctorAppointmentsQuery $q) => (new ListHospitalDoctorAppointmentsHandler($container->get(AppointmentRepositoryInterface::class)))($q));
        $queries->register(ListDoctorAppointmentsForHospitalAdminQuery::class, static fn (ListDoctorAppointmentsForHospitalAdminQuery $q) => (new ListDoctorAppointmentsForHospitalAdminHandler($container->get(AppointmentRepositoryInterface::class), $queries))($q));
        $queries->register(GetDoctorBookingPageDataQuery::class, static fn (GetDoctorBookingPageDataQuery $q) => (new GetDoctorBookingPageDataHandler($queries))($q));
        $queries->register(GetHospitalBookingPageDataQuery::class, static fn (GetHospitalBookingPageDataQuery $q) => (new GetHospitalBookingPageDataHandler($queries))($q));
        $queries->register(GetDoctorDashboardDataQuery::class, static fn (GetDoctorDashboardDataQuery $q) => (new GetDoctorDashboardDataHandler($container->get(AppointmentRepositoryInterface::class), $queries))($q));

        $events->subscribe(
            UserEmailChangedEvent::class,
            static fn (UserEmailChangedEvent $event) => (new SyncAppointmentEmailOnUserEmailChanged(
                $container->get(AppointmentRepositoryInterface::class),
                $container->get(AppointmentHistoryRepositoryInterface::class)
            ))($event)
        );

        $router->get('/api/bookings/context/doctor/{id}', static fn (array $p) => $container->get(BookDoctorPageController::class)($p));
        $router->get('/api/bookings/context/hospital/{id}', static fn (array $p) => $container->get(BookHospitalPageController::class)($p));
        $router->get('/api/bookings', static fn () => $container->get(MyAppointmentsPageController::class)());
        $router->post('/api/bookings', static fn () => $container->get(BookAppointmentController::class)());
        $router->patch('/api/bookings/{id}/reschedule', static fn (array $p) => $container->get(RescheduleBookingController::class)($p));
        $router->delete('/api/bookings/{id}', static fn (array $p) => $container->get(CancelBookingController::class)($p));
        $router->get('/api/bookings/token', static fn () => $container->get(GetTokenNumberController::class)());
        $router->get('/api/bookings/count', static fn () => $container->get(CountBookingRowController::class)());
        $router->get('/api/bookings/booked-dates', static fn () => $container->get(FetchBookedDatesController::class)());

        $router->get('/api/doctor/dashboard', static fn () => $container->get(DoctorDashboardController::class)());
        $router->get('/api/doctor/appointments', static fn () => $container->get(FetchAppointmentsController::class)());
        $router->get('/api/doctor/history', static fn () => $container->get(FetchHistoryController::class)());
        $router->post('/api/doctor/appointments/{id}/complete', static fn (array $p) => $container->get(CompleteAppointmentController::class)($p));

        $router->get('/api/hospital-admin/doctors/{id}/appointments', static fn (array $p) => $container->get(HospitalAdminViewAppointmentsController::class)($p));
    }
}
