<?php

declare(strict_types=1);

namespace App\Emergency\Infrastructure\Provider;

use App\Emergency\Application\Command\SubmitEmergencyRequestCommand;
use App\Emergency\Application\Command\SubmitEmergencyRequestHandler;
use App\Emergency\Application\Query\ListEmergencyRequestsHandler;
use App\Emergency\Application\Query\ListEmergencyRequestsQuery;
use App\Emergency\Application\Query\ListHospitalEmergencyRequestsHandler;
use App\Emergency\Application\Query\ListHospitalEmergencyRequestsQuery;
use App\Emergency\Domain\Repository\EmergencyRequestRepositoryInterface;
use App\Emergency\Infrastructure\Persistence\PdoEmergencyRequestRepository;
use App\Emergency\Presentation\Http\Controller\CheckEmergencyController;
use App\Emergency\Presentation\Http\Controller\CheckHospitalEmergencyController;
use App\Emergency\Presentation\Http\Controller\EmergencyCasePageController;
use App\Shared\Application\Bus\CommandBusInterface;
use App\Shared\Application\Bus\EventBusInterface;
use App\Shared\Application\Bus\QueryBusInterface;
use App\Shared\Infrastructure\Container\Container;
use App\Shared\Infrastructure\Http\Router;
use App\Shared\Infrastructure\Persistence\PdoConnectionFactory;
use App\Shared\Infrastructure\Provider\ServiceProviderInterface;

final class EmergencyServiceProvider implements ServiceProviderInterface
{
    public function register(Container $container): void
    {
        $container->singleton(
            EmergencyRequestRepositoryInterface::class,
            static fn (Container $c) => new PdoEmergencyRequestRepository(
                $c->get(PdoConnectionFactory::class)->defaultConnection()
            )
        );

        $container->singleton(
            EmergencyCasePageController::class,
            static fn (Container $c) => new EmergencyCasePageController(
                $c->get(CommandBusInterface::class),
                $c->get(QueryBusInterface::class)
            )
        );

        $container->singleton(
            CheckEmergencyController::class,
            static fn (Container $c) => new CheckEmergencyController($c->get(QueryBusInterface::class))
        );

        $container->singleton(
            CheckHospitalEmergencyController::class,
            static fn (Container $c) => new CheckHospitalEmergencyController($c->get(QueryBusInterface::class))
        );
    }

    public function boot(
        Container $container,
        Router $router,
        CommandBusInterface $commands,
        QueryBusInterface $queries,
        EventBusInterface $events
    ): void {
        $commands->register(
            SubmitEmergencyRequestCommand::class,
            static fn (SubmitEmergencyRequestCommand $cmd) => (new SubmitEmergencyRequestHandler(
                $container->get(EmergencyRequestRepositoryInterface::class),
                $queries
            ))($cmd)
        );

        $queries->register(
            ListEmergencyRequestsQuery::class,
            static fn (ListEmergencyRequestsQuery $q) => (new ListEmergencyRequestsHandler(
                $container->get(EmergencyRequestRepositoryInterface::class)
            ))($q)
        );

        $queries->register(
            ListHospitalEmergencyRequestsQuery::class,
            static fn (ListHospitalEmergencyRequestsQuery $q) => (new ListHospitalEmergencyRequestsHandler(
                $container->get(EmergencyRequestRepositoryInterface::class)
            ))($q)
        );

        $router->register('/DAS/emergency', static fn () => $container->get(EmergencyCasePageController::class)());
        $router->register('/DAS/emergency_case.php', static fn () => $container->get(EmergencyCasePageController::class)());
        $router->register('/DAS/api/emergency/check', static fn () => $container->get(CheckEmergencyController::class)());
        $router->register('/DAS/api/emergency/hospital-check', static fn () => $container->get(CheckHospitalEmergencyController::class)());
    }
}
