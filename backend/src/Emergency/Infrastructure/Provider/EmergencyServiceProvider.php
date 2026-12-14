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
use App\Emergency\Presentation\Http\Controller\EmergencyHospitalsController;
use App\Emergency\Presentation\Http\Controller\SubmitEmergencyController;
use App\Shared\Application\Bus\CommandBusInterface;
use App\Shared\Application\Bus\EventBusInterface;
use App\Shared\Application\Bus\QueryBusInterface;
use App\Shared\Infrastructure\Container\Container;
use App\Shared\Infrastructure\Http\JsonRequest;
use App\Shared\Infrastructure\Http\JwtAuthContext;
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
            EmergencyHospitalsController::class,
            static fn (Container $c) => new EmergencyHospitalsController($c->get(QueryBusInterface::class))
        );

        $container->singleton(
            SubmitEmergencyController::class,
            static fn (Container $c) => new SubmitEmergencyController(
                $c->get(CommandBusInterface::class),
                $c->get(JsonRequest::class)
            )
        );

        $container->singleton(
            CheckEmergencyController::class,
            static fn (Container $c) => new CheckEmergencyController(
                $c->get(QueryBusInterface::class),
                $c->get(JwtAuthContext::class)
            )
        );

        $container->singleton(
            CheckHospitalEmergencyController::class,
            static fn (Container $c) => new CheckHospitalEmergencyController(
                $c->get(QueryBusInterface::class),
                $c->get(JwtAuthContext::class)
            )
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

        $router->get('/api/emergency/hospitals', static fn () => $container->get(EmergencyHospitalsController::class)());
        $router->post('/api/emergency', static fn () => $container->get(SubmitEmergencyController::class)());
        $router->get('/api/emergency', static fn () => $container->get(CheckEmergencyController::class)());
        $router->get('/api/emergency/hospital', static fn () => $container->get(CheckHospitalEmergencyController::class)());
    }
}
