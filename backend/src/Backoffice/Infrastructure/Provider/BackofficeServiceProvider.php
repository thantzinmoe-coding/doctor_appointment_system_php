<?php

declare(strict_types=1);

namespace App\Backoffice\Infrastructure\Provider;

use App\Backoffice\Application\Query\GetHospitalDashboardOverviewHandler;
use App\Backoffice\Application\Query\GetHospitalDashboardOverviewQuery;
use App\Backoffice\Application\Query\GetSystemDashboardOverviewHandler;
use App\Backoffice\Application\Query\GetSystemDashboardOverviewQuery;
use App\Backoffice\Presentation\Http\Controller\AdminDashboardController;
use App\Backoffice\Presentation\Http\Controller\HealthCheckController;
use App\Backoffice\Presentation\Http\Controller\HomePageController;
use App\Backoffice\Presentation\Http\Controller\HospitalDashboardController;
use App\Shared\Application\Bus\CommandBusInterface;
use App\Shared\Application\Bus\EventBusInterface;
use App\Shared\Application\Bus\QueryBusInterface;
use App\Shared\Infrastructure\Cache\RedisClient;
use App\Shared\Infrastructure\Container\Container;
use App\Shared\Infrastructure\Http\JwtAuthContext;
use App\Shared\Infrastructure\Http\Router;
use App\Shared\Infrastructure\Persistence\PdoConnectionFactory;
use App\Shared\Infrastructure\Provider\ServiceProviderInterface;
use App\Shared\Infrastructure\Storage\CloudinaryClient;

final class BackofficeServiceProvider implements ServiceProviderInterface
{
    public function register(Container $container): void
    {
        $container->singleton(
            HomePageController::class,
            static fn (Container $c) => new HomePageController(
                $c->get(QueryBusInterface::class)
            )
        );

        $container->singleton(
            HospitalDashboardController::class,
            static fn (Container $c) => new HospitalDashboardController(
                $c->get(QueryBusInterface::class),
                $c->get(JwtAuthContext::class)
            )
        );

        $container->singleton(
            AdminDashboardController::class,
            static fn (Container $c) => new AdminDashboardController(
                $c->get(QueryBusInterface::class),
                $c->get(JwtAuthContext::class)
            )
        );

        $container->singleton(
            HealthCheckController::class,
            static fn (Container $c) => new HealthCheckController(
                $c->get(PdoConnectionFactory::class),
                $c->get(RedisClient::class),
                $c->get(CloudinaryClient::class)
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
        $queries->register(
            GetHospitalDashboardOverviewQuery::class,
            static fn (GetHospitalDashboardOverviewQuery $q) => (new GetHospitalDashboardOverviewHandler($queries))($q)
        );

        $queries->register(
            GetSystemDashboardOverviewQuery::class,
            static fn (GetSystemDashboardOverviewQuery $q) => (new GetSystemDashboardOverviewHandler($queries))($q)
        );

        $router->get('/api/home', static fn () => $container->get(HomePageController::class)());
        $router->get('/api/hospital-admin/overview', static fn () => $container->get(HospitalDashboardController::class)());
        $router->get('/api/system-admin/overview', static fn () => $container->get(AdminDashboardController::class)());
        $router->get('/health', static fn () => $container->get(HealthCheckController::class)());
        $router->get('/DAS/health', static fn () => $container->get(HealthCheckController::class)());
    }
}
