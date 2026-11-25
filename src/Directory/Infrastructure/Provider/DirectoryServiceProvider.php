<?php

declare(strict_types=1);

namespace App\Directory\Infrastructure\Provider;

use App\Directory\Application\Command\AddDoctorAvailabilityCommand;
use App\Directory\Application\Command\AddDoctorAvailabilityHandler;
use App\Directory\Application\Command\AddDoctorCommand;
use App\Directory\Application\Command\AddDoctorHandler;
use App\Directory\Application\Command\DeleteAvailabilitySlotCommand;
use App\Directory\Application\Command\DeleteAvailabilitySlotHandler;
use App\Directory\Application\Command\DeleteDoctorCommand;
use App\Directory\Application\Command\DeleteDoctorHandler;
use App\Directory\Application\Command\DeleteHospitalCommand;
use App\Directory\Application\Command\DeleteHospitalHandler;
use App\Directory\Application\Command\SaveDoctorCommand;
use App\Directory\Application\Command\SaveDoctorHandler;
use App\Directory\Application\Command\SaveHospitalCommand;
use App\Directory\Application\Command\SaveHospitalHandler;
use App\Directory\Application\Command\UpdateDoctorBasicCommand;
use App\Directory\Application\Command\UpdateDoctorBasicHandler;
use App\Directory\Application\Command\UpdateDoctorWithAvailabilityCommand;
use App\Directory\Application\Command\UpdateDoctorWithAvailabilityHandler;
use App\Directory\Application\Command\UploadDoctorProfileImageCommand;
use App\Directory\Application\Command\UploadDoctorProfileImageHandler;
use App\Directory\Application\Command\UploadHospitalProfileImageCommand;
use App\Directory\Application\Command\UploadHospitalProfileImageHandler;
use App\Directory\Application\Service\ProfileImageUploadService;
use App\Directory\Application\Query\FilterDoctorsHandler;
use App\Directory\Application\Query\FilterDoctorsQuery;
use App\Directory\Application\Query\GetAllHospitalsCountHandler;
use App\Directory\Application\Query\GetAllHospitalsCountQuery;
use App\Directory\Application\Query\GetAvailableDaysForDoctorHospitalHandler;
use App\Directory\Application\Query\GetAvailableDaysForDoctorHospitalQuery;
use App\Directory\Application\Query\GetAvailableTimesForDateHandler;
use App\Directory\Application\Query\GetAvailableTimesForDateQuery;
use App\Directory\Application\Query\GetAvailableTimesForDayHandler;
use App\Directory\Application\Query\GetAvailableTimesForDayQuery;
use App\Directory\Application\Query\GetDoctorAvailabilityHandler;
use App\Directory\Application\Query\GetDoctorAvailabilityQuery;
use App\Directory\Application\Query\GetDoctorByIdHandler;
use App\Directory\Application\Query\GetDoctorByIdQuery;
use App\Directory\Application\Query\GetDoctorEditDetailsHandler;
use App\Directory\Application\Query\GetDoctorEditDetailsQuery;
use App\Directory\Application\Query\GetDoctorsByIdsHandler;
use App\Directory\Application\Query\GetDoctorsByIdsQuery;
use App\Directory\Application\Query\GetDoctorsInHospitalHandler;
use App\Directory\Application\Query\GetDoctorsInHospitalQuery;
use App\Directory\Application\Query\GetEmergencyHospitalsHandler;
use App\Directory\Application\Query\GetEmergencyHospitalsQuery;
use App\Directory\Application\Query\GetHospitalAvailabilitySummaryHandler;
use App\Directory\Application\Query\GetHospitalAvailabilitySummaryQuery;
use App\Directory\Application\Query\GetHospitalByIdHandler;
use App\Directory\Application\Query\GetHospitalByIdQuery;
use App\Directory\Application\Query\GetHospitalsByIdsHandler;
use App\Directory\Application\Query\GetHospitalsByIdsQuery;
use App\Directory\Application\Query\GetUpcomingAvailableDatesHandler;
use App\Directory\Application\Query\GetUpcomingAvailableDatesQuery;
use App\Directory\Application\Query\IsEmergencyHospitalHandler;
use App\Directory\Application\Query\IsEmergencyHospitalQuery;
use App\Directory\Application\Query\ListAllDoctorsBasicHandler;
use App\Directory\Application\Query\ListAllDoctorsBasicQuery;
use App\Directory\Application\Query\ListAllHospitalsHandler;
use App\Directory\Application\Query\ListAllHospitalsQuery;
use App\Directory\Application\Query\ListDistinctJobTypesHandler;
use App\Directory\Application\Query\ListDistinctJobTypesQuery;
use App\Directory\Application\Query\ListDoctorsPaginatedHandler;
use App\Directory\Application\Query\ListDoctorsPaginatedQuery;
use App\Directory\Application\Query\LookupDoctorCredentialsByEmailHandler;
use App\Directory\Application\Query\LookupDoctorCredentialsByEmailQuery;
use App\Directory\Application\Query\SearchDoctorsHandler;
use App\Directory\Application\Query\SearchDoctorsQuery;
use App\Directory\Application\Query\SearchHospitalsHandler;
use App\Directory\Application\Query\SearchHospitalsQuery;
use App\Directory\Domain\Repository\AvailabilityRepositoryInterface;
use App\Directory\Domain\Repository\DoctorRepositoryInterface;
use App\Directory\Domain\Repository\HospitalRepositoryInterface;
use App\Directory\Domain\Service\ProfileImageStorageInterface;
use App\Directory\Infrastructure\Persistence\PdoAvailabilityRepository;
use App\Directory\Infrastructure\Persistence\PdoDoctorRepository;
use App\Directory\Infrastructure\Persistence\PdoHospitalRepository;
use App\Directory\Infrastructure\Storage\CloudinaryProfileImageStorage;
use App\Directory\Infrastructure\Storage\LocalProfileImageStorage;
use App\Directory\Presentation\Http\Controller\AddDoctorAvailabilityController;
use App\Directory\Presentation\Http\Controller\AddDoctorController;
use App\Directory\Presentation\Http\Controller\AddDoctorPageController;
use App\Directory\Presentation\Http\Controller\AddHospitalController;
use App\Directory\Presentation\Http\Controller\DeleteDoctorAvailabilityController;
use App\Directory\Presentation\Http\Controller\DeleteDoctorController;
use App\Directory\Presentation\Http\Controller\EditDoctorController;
use App\Directory\Presentation\Http\Controller\FetchAvailableDatesController;
use App\Directory\Presentation\Http\Controller\FetchAvailableTimesController;
use App\Directory\Presentation\Http\Controller\FetchDatesController;
use App\Directory\Presentation\Http\Controller\FetchHospitalsController;
use App\Directory\Presentation\Http\Controller\FetchTimesController;
use App\Directory\Presentation\Http\Controller\FilterDoctorsController;
use App\Directory\Presentation\Http\Controller\FindDoctorPageController;
use App\Directory\Presentation\Http\Controller\FindHospitalPageController;
use App\Directory\Presentation\Http\Controller\GetDoctorsController;
use App\Directory\Presentation\Http\Controller\HospitalAdminDoctorsController;
use App\Directory\Presentation\Http\Controller\SearchDoctorsController;
use App\Directory\Presentation\Http\Controller\SystemAdminHospitalsController;
use App\Directory\Presentation\Http\Controller\UploadDoctorProfileImageController;
use App\Directory\Presentation\Http\Controller\UploadHospitalProfileImageController;
use App\Directory\Presentation\Http\Support\ProfileImageUploadResponder;
use App\Shared\Application\Bus\CommandBusInterface;
use App\Shared\Application\Bus\EventBusInterface;
use App\Shared\Application\Bus\QueryBusInterface;
use App\Shared\Infrastructure\Container\Container;
use App\Shared\Infrastructure\Http\Router;
use App\Shared\Infrastructure\Http\SessionAuthContext;
use App\Shared\Infrastructure\Persistence\PdoConnectionFactory;
use App\Shared\Infrastructure\Provider\ServiceProviderInterface;
use App\Shared\Infrastructure\Storage\CloudinaryClient;

final class DirectoryServiceProvider implements ServiceProviderInterface
{
    public function register(Container $container): void
    {
        $container->singleton(
            HospitalRepositoryInterface::class,
            static fn (Container $c) => new PdoHospitalRepository(
                $c->get(PdoConnectionFactory::class)->defaultConnection()
            )
        );

        $container->singleton(
            DoctorRepositoryInterface::class,
            static fn (Container $c) => new PdoDoctorRepository(
                $c->get(PdoConnectionFactory::class)->defaultConnection()
            )
        );

        $container->singleton(
            AvailabilityRepositoryInterface::class,
            static fn (Container $c) => new PdoAvailabilityRepository(
                $c->get(PdoConnectionFactory::class)->defaultConnection()
            )
        );

        $container->singleton(
            ProfileImageStorageInterface::class,
            static function (Container $c): ProfileImageStorageInterface {
                /** @var CloudinaryClient $cloudinary */
                $cloudinary = $c->get(CloudinaryClient::class);
                if ($cloudinary->isConfigured()) {
                    return new CloudinaryProfileImageStorage($cloudinary);
                }
                return new LocalProfileImageStorage(dirname(__DIR__, 4) . '/public/uploads');
            }
        );
        $container->singleton(
            ProfileImageUploadService::class,
            static fn (Container $c) => new ProfileImageUploadService($c->get(ProfileImageStorageInterface::class))
        );
        $container->singleton(
            ProfileImageUploadResponder::class,
            static fn (Container $c) => new ProfileImageUploadResponder($c->get(CommandBusInterface::class), $c->get(SessionAuthContext::class))
        );

        $container->singleton(FindDoctorPageController::class, static fn (Container $c) => new FindDoctorPageController($c->get(QueryBusInterface::class), $c->get(SessionAuthContext::class)));
        $container->singleton(FindHospitalPageController::class, static fn (Container $c) => new FindHospitalPageController($c->get(QueryBusInterface::class), $c->get(SessionAuthContext::class)));
        $container->singleton(GetDoctorsController::class, static fn (Container $c) => new GetDoctorsController($c->get(QueryBusInterface::class), $c->get(SessionAuthContext::class)));
        $container->singleton(SearchDoctorsController::class, static fn (Container $c) => new SearchDoctorsController($c->get(QueryBusInterface::class), $c->get(SessionAuthContext::class)));
        $container->singleton(FilterDoctorsController::class, static fn (Container $c) => new FilterDoctorsController($c->get(QueryBusInterface::class), $c->get(SessionAuthContext::class)));
        $container->singleton(FetchHospitalsController::class, static fn (Container $c) => new FetchHospitalsController($c->get(QueryBusInterface::class)));
        $container->singleton(FetchDatesController::class, static fn (Container $c) => new FetchDatesController($c->get(QueryBusInterface::class)));
        $container->singleton(FetchTimesController::class, static fn (Container $c) => new FetchTimesController($c->get(QueryBusInterface::class)));
        $container->singleton(FetchAvailableDatesController::class, static fn (Container $c) => new FetchAvailableDatesController($c->get(QueryBusInterface::class)));
        $container->singleton(FetchAvailableTimesController::class, static fn (Container $c) => new FetchAvailableTimesController($c->get(QueryBusInterface::class)));
        $container->singleton(AddDoctorController::class, static fn (Container $c) => new AddDoctorController($c->get(CommandBusInterface::class), $c->get(SessionAuthContext::class)));
        $container->singleton(AddDoctorPageController::class, static fn () => new AddDoctorPageController());
        $container->singleton(AddHospitalController::class, static fn (Container $c) => new AddHospitalController($c->get(CommandBusInterface::class), $c->get(QueryBusInterface::class), $c->get(SessionAuthContext::class)));
        $container->singleton(AddDoctorAvailabilityController::class, static fn (Container $c) => new AddDoctorAvailabilityController($c->get(CommandBusInterface::class), $c->get(QueryBusInterface::class), $c->get(SessionAuthContext::class)));
        $container->singleton(EditDoctorController::class, static fn (Container $c) => new EditDoctorController($c->get(CommandBusInterface::class), $c->get(QueryBusInterface::class), $c->get(SessionAuthContext::class)));
        $container->singleton(DeleteDoctorController::class, static fn (Container $c) => new DeleteDoctorController($c->get(CommandBusInterface::class), $c->get(SessionAuthContext::class)));
        $container->singleton(DeleteDoctorAvailabilityController::class, static fn (Container $c) => new DeleteDoctorAvailabilityController($c->get(CommandBusInterface::class), $c->get(SessionAuthContext::class)));
        $container->singleton(HospitalAdminDoctorsController::class, static fn (Container $c) => new HospitalAdminDoctorsController($c->get(CommandBusInterface::class), $c->get(QueryBusInterface::class)));
        $container->singleton(SystemAdminHospitalsController::class, static fn (Container $c) => new SystemAdminHospitalsController($c->get(CommandBusInterface::class), $c->get(QueryBusInterface::class)));
        $container->singleton(UploadDoctorProfileImageController::class, static fn (Container $c) => new UploadDoctorProfileImageController($c->get(SessionAuthContext::class), $c->get(ProfileImageUploadResponder::class)));
        $container->singleton(UploadHospitalProfileImageController::class, static fn (Container $c) => new UploadHospitalProfileImageController($c->get(SessionAuthContext::class), $c->get(ProfileImageUploadResponder::class)));
    }

    public function boot(
        Container $container,
        Router $router,
        CommandBusInterface $commands,
        QueryBusInterface $queries,
        EventBusInterface $events
    ): void {
        // Commands
        $commands->register(AddDoctorCommand::class, static fn (AddDoctorCommand $cmd) => (new AddDoctorHandler($container->get(DoctorRepositoryInterface::class), $container->get(ProfileImageStorageInterface::class)))($cmd));
        $commands->register(SaveDoctorCommand::class, static fn (SaveDoctorCommand $cmd) => (new SaveDoctorHandler($container->get(DoctorRepositoryInterface::class)))($cmd));
        $commands->register(SaveHospitalCommand::class, static fn (SaveHospitalCommand $cmd) => (new SaveHospitalHandler($container->get(HospitalRepositoryInterface::class), $container->get(ProfileImageStorageInterface::class)))($cmd));
        $commands->register(DeleteHospitalCommand::class, static fn (DeleteHospitalCommand $cmd) => (new DeleteHospitalHandler($container->get(HospitalRepositoryInterface::class)))($cmd));
        $commands->register(AddDoctorAvailabilityCommand::class, static fn (AddDoctorAvailabilityCommand $cmd) => (new AddDoctorAvailabilityHandler($container->get(AvailabilityRepositoryInterface::class)))($cmd));
        $commands->register(UpdateDoctorWithAvailabilityCommand::class, static fn (UpdateDoctorWithAvailabilityCommand $cmd) => (new UpdateDoctorWithAvailabilityHandler($container->get(DoctorRepositoryInterface::class), $container->get(AvailabilityRepositoryInterface::class)))($cmd));
        $commands->register(UpdateDoctorBasicCommand::class, static fn (UpdateDoctorBasicCommand $cmd) => (new UpdateDoctorBasicHandler($container->get(DoctorRepositoryInterface::class)))($cmd));
        $commands->register(DeleteDoctorCommand::class, static fn (DeleteDoctorCommand $cmd) => (new DeleteDoctorHandler($container->get(AvailabilityRepositoryInterface::class), $container->get(DoctorRepositoryInterface::class)))($cmd));
        $commands->register(DeleteAvailabilitySlotCommand::class, static fn (DeleteAvailabilitySlotCommand $cmd) => (new DeleteAvailabilitySlotHandler($container->get(AvailabilityRepositoryInterface::class)))($cmd));
        $commands->register(UploadDoctorProfileImageCommand::class, static fn (UploadDoctorProfileImageCommand $cmd) => (new UploadDoctorProfileImageHandler($container->get(DoctorRepositoryInterface::class), $container->get(ProfileImageUploadService::class)))($cmd));
        $commands->register(UploadHospitalProfileImageCommand::class, static fn (UploadHospitalProfileImageCommand $cmd) => (new UploadHospitalProfileImageHandler($container->get(HospitalRepositoryInterface::class), $container->get(ProfileImageUploadService::class)))($cmd));

        // Queries (public contracts + internal)
        $queries->register(LookupDoctorCredentialsByEmailQuery::class, static fn (LookupDoctorCredentialsByEmailQuery $q) => (new LookupDoctorCredentialsByEmailHandler($container->get(DoctorRepositoryInterface::class)))($q));
        $queries->register(GetDoctorByIdQuery::class, static fn (GetDoctorByIdQuery $q) => (new GetDoctorByIdHandler($container->get(DoctorRepositoryInterface::class)))($q));
        $queries->register(GetDoctorsByIdsQuery::class, static fn (GetDoctorsByIdsQuery $q) => (new GetDoctorsByIdsHandler($container->get(DoctorRepositoryInterface::class)))($q));
        $queries->register(GetHospitalByIdQuery::class, static fn (GetHospitalByIdQuery $q) => (new GetHospitalByIdHandler($container->get(HospitalRepositoryInterface::class)))($q));
        $queries->register(GetHospitalsByIdsQuery::class, static fn (GetHospitalsByIdsQuery $q) => (new GetHospitalsByIdsHandler($container->get(HospitalRepositoryInterface::class)))($q));
        $queries->register(GetEmergencyHospitalsQuery::class, static fn (GetEmergencyHospitalsQuery $q) => (new GetEmergencyHospitalsHandler($container->get(HospitalRepositoryInterface::class)))($q));
        $queries->register(IsEmergencyHospitalQuery::class, static fn (IsEmergencyHospitalQuery $q) => (new IsEmergencyHospitalHandler($container->get(HospitalRepositoryInterface::class)))($q));
        $queries->register(GetDoctorAvailabilityQuery::class, static fn (GetDoctorAvailabilityQuery $q) => (new GetDoctorAvailabilityHandler($container->get(AvailabilityRepositoryInterface::class)))($q));
        $queries->register(GetHospitalAvailabilitySummaryQuery::class, static fn (GetHospitalAvailabilitySummaryQuery $q) => (new GetHospitalAvailabilitySummaryHandler($container->get(AvailabilityRepositoryInterface::class), $container->get(DoctorRepositoryInterface::class)))($q));
        $queries->register(GetAllHospitalsCountQuery::class, static fn (GetAllHospitalsCountQuery $q) => (new GetAllHospitalsCountHandler($container->get(HospitalRepositoryInterface::class)))($q));

        $queries->register(ListDoctorsPaginatedQuery::class, static fn (ListDoctorsPaginatedQuery $q) => (new ListDoctorsPaginatedHandler($container->get(DoctorRepositoryInterface::class)))($q));
        $queries->register(SearchDoctorsQuery::class, static fn (SearchDoctorsQuery $q) => (new SearchDoctorsHandler($container->get(DoctorRepositoryInterface::class)))($q));
        $queries->register(FilterDoctorsQuery::class, static fn (FilterDoctorsQuery $q) => (new FilterDoctorsHandler($container->get(DoctorRepositoryInterface::class)))($q));
        $queries->register(ListDistinctJobTypesQuery::class, static fn (ListDistinctJobTypesQuery $q) => (new ListDistinctJobTypesHandler($container->get(DoctorRepositoryInterface::class)))($q));
        $queries->register(SearchHospitalsQuery::class, static fn (SearchHospitalsQuery $q) => (new SearchHospitalsHandler($container->get(HospitalRepositoryInterface::class)))($q));
        $queries->register(ListAllHospitalsQuery::class, static fn (ListAllHospitalsQuery $q) => (new ListAllHospitalsHandler($container->get(HospitalRepositoryInterface::class)))($q));
        $queries->register(ListAllDoctorsBasicQuery::class, static fn (ListAllDoctorsBasicQuery $q) => (new ListAllDoctorsBasicHandler($container->get(DoctorRepositoryInterface::class)))($q));
        $queries->register(GetAvailableDaysForDoctorHospitalQuery::class, static fn (GetAvailableDaysForDoctorHospitalQuery $q) => (new GetAvailableDaysForDoctorHospitalHandler($container->get(AvailabilityRepositoryInterface::class)))($q));
        $queries->register(GetUpcomingAvailableDatesQuery::class, static fn (GetUpcomingAvailableDatesQuery $q) => (new GetUpcomingAvailableDatesHandler($container->get(AvailabilityRepositoryInterface::class)))($q));
        $queries->register(GetAvailableTimesForDateQuery::class, static fn (GetAvailableTimesForDateQuery $q) => (new GetAvailableTimesForDateHandler($container->get(AvailabilityRepositoryInterface::class)))($q));
        $queries->register(GetAvailableTimesForDayQuery::class, static fn (GetAvailableTimesForDayQuery $q) => (new GetAvailableTimesForDayHandler($container->get(AvailabilityRepositoryInterface::class)))($q));
        $queries->register(GetDoctorEditDetailsQuery::class, static fn (GetDoctorEditDetailsQuery $q) => (new GetDoctorEditDetailsHandler($container->get(DoctorRepositoryInterface::class), $container->get(AvailabilityRepositoryInterface::class)))($q));
        $queries->register(GetDoctorsInHospitalQuery::class, static fn (GetDoctorsInHospitalQuery $q) => (new GetDoctorsInHospitalHandler($container->get(HospitalRepositoryInterface::class), $container->get(AvailabilityRepositoryInterface::class), $container->get(DoctorRepositoryInterface::class)))($q));

        // Routes
        $router->register('/DAS/doctor', static fn () => $container->get(FindDoctorPageController::class)());
        $router->register('/DAS/hospital', static fn () => $container->get(FindHospitalPageController::class)());
        $router->register('/DAS/add-hospital', static fn () => $container->get(AddHospitalController::class)());
        $router->register('/DAS/add-doctor', static fn () => $container->get(AddDoctorPageController::class)());
        $router->register('/DAS/add-doctor-availability', static fn () => $container->get(AddDoctorAvailabilityController::class)());
        $router->register('/DAS/edit-doctor', static fn () => $container->get(EditDoctorController::class)());
        $router->register('/DAS/delete-doctor-availability', static fn () => $container->get(DeleteDoctorAvailabilityController::class)());
        $router->register('/DAS/hospital-admin', static fn () => $container->get(HospitalAdminDoctorsController::class)());
        $router->register('/DAS/system-admin/hospitals', static fn () => $container->get(SystemAdminHospitalsController::class)());
        $router->register('/DAS/doctor/upload-profile-image', static fn () => $container->get(UploadDoctorProfileImageController::class)());
        $router->register('/DAS/hospital/upload-profile-image', static fn () => $container->get(UploadHospitalProfileImageController::class)());

        // API / action endpoints
        $router->register('/DAS/api/doctors', static fn () => $container->get(GetDoctorsController::class)());
        $router->register('/DAS/api/doctors/search', static fn () => $container->get(SearchDoctorsController::class)());
        $router->register('/DAS/api/doctors/filter', static fn () => $container->get(FilterDoctorsController::class)());
        $router->register('/DAS/api/doctors/add', static fn () => $container->get(AddDoctorController::class)());
        $router->register('/DAS/api/doctors/delete', static fn () => $container->get(DeleteDoctorController::class)());
        $router->register('/DAS/api/hospitals', static fn () => $container->get(FetchHospitalsController::class)());
        $router->register('/DAS/api/schedule/dates', static fn () => $container->get(FetchDatesController::class)());
        $router->register('/DAS/api/schedule/times', static fn () => $container->get(FetchTimesController::class)());
        $router->register('/DAS/api/schedule/available-dates', static fn () => $container->get(FetchAvailableDatesController::class)());
        $router->register('/DAS/api/schedule/available-times', static fn () => $container->get(FetchAvailableTimesController::class)());
    }
}
