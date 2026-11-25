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
use App\Backoffice\Presentation\Http\Controller\SystemSelectionPageController;
use App\Shared\Application\Bus\CommandBusInterface;
use App\Shared\Application\Bus\EventBusInterface;
use App\Shared\Application\Bus\QueryBusInterface;
use App\Shared\Infrastructure\Cache\RedisClient;
use App\Shared\Infrastructure\Container\Container;
use App\Shared\Infrastructure\Http\Router;
use App\Shared\Infrastructure\Http\SessionAuthContext;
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
                $c->get(QueryBusInterface::class),
                $c->get(SessionAuthContext::class)
            )
        );

        $container->singleton(
            SystemSelectionPageController::class,
            static fn () => new SystemSelectionPageController()
        );

        $container->singleton(
            HospitalDashboardController::class,
            static fn (Container $c) => new HospitalDashboardController(
                $c->get(QueryBusInterface::class),
                $c->get(SessionAuthContext::class)
            )
        );

        $container->singleton(
            AdminDashboardController::class,
            static fn (Container $c) => new AdminDashboardController(
                $c->get(CommandBusInterface::class),
                $c->get(QueryBusInterface::class),
                $c->get(SessionAuthContext::class)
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

        $router->register('/', static function (): void {
            header('Location: /DAS/Home');
        });
        $router->register('/DAS/Home', static fn () => $container->get(HomePageController::class)());
        $router->register('/DAS/home', static fn () => $container->get(HomePageController::class)());
        $router->register('/DAS/adminDashboard-system', static fn () => $container->get(SystemSelectionPageController::class)());
        $router->register('/DAS/adminDashboard-hospital', static fn () => $container->get(HospitalDashboardController::class)());
        $router->register('/DAS/admin-console', static fn () => $container->get(AdminDashboardController::class)());
        $router->register('/DAS/health', static fn () => $container->get(HealthCheckController::class)());
        $router->register('/health', static fn () => $container->get(HealthCheckController::class)());
    }
}
