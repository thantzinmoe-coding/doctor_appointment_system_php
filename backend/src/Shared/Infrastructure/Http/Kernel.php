<?php

declare(strict_types=1);

namespace App\Shared\Infrastructure\Http;

use App\Shared\Application\Bus\CommandBusInterface;
use App\Shared\Application\Bus\EventBusInterface;
use App\Shared\Application\Bus\QueryBusInterface;
use App\Shared\Infrastructure\Bus\InMemoryCommandBus;
use App\Shared\Infrastructure\Bus\InMemoryEventBus;
use App\Shared\Infrastructure\Bus\InMemoryQueryBus;
use App\Shared\Infrastructure\Cache\RedisClient;
use App\Shared\Infrastructure\Container\Container;
use App\Shared\Infrastructure\Persistence\PdoConnectionFactory;
use App\Shared\Infrastructure\Provider\ServiceProviderInterface;
use App\Shared\Infrastructure\Storage\CloudinaryClient;

final class Kernel
{
    private static ?self $instance = null;

    private Container $container;
    private Router $router;

    /** @param list<class-string<ServiceProviderInterface>> $providerClasses */
    public function __construct(array $providerClasses = [])
    {
        $this->container = new Container();
        $this->router = new Router();

        $commands = new InMemoryCommandBus();
        $queries = new InMemoryQueryBus();
        $events = new InMemoryEventBus();

        $this->container->instance(Container::class, $this->container);
        $this->container->instance(Router::class, $this->router);
        $this->container->instance(CommandBusInterface::class, $commands);
        $this->container->instance(QueryBusInterface::class, $queries);
        $this->container->instance(EventBusInterface::class, $events);
        $this->container->singleton(PdoConnectionFactory::class, static fn () => new PdoConnectionFactory());
        $this->container->singleton(RedisClient::class, static fn () => RedisClient::fromEnvironment());
        $this->container->singleton(CloudinaryClient::class, static fn () => CloudinaryClient::fromEnvironment());
        $this->container->singleton(JsonRequest::class, static fn () => new JsonRequest());
        $this->container->singleton(JwtService::class, static fn () => JwtService::fromEnvironment());
        $this->container->singleton(
            JwtAuthContext::class,
            static fn (Container $c) => new JwtAuthContext($c->get(JwtService::class), $c->get(JsonRequest::class))
        );

        /** @var list<ServiceProviderInterface> $providers */
        $providers = [];
        foreach ($providerClasses as $providerClass) {
            if (class_exists($providerClass)) {
                $provider = new $providerClass();
                $provider->register($this->container);
                $providers[] = $provider;
            }
        }

        foreach ($providers as $provider) {
            $provider->boot($this->container, $this->router, $commands, $queries, $events);
        }
    }

    public static function boot(): self
    {
        if (self::$instance === null) {
            self::$instance = new self([
                'App\\Chat\\Infrastructure\\Provider\\ChatServiceProvider',
                'App\\Notification\\Infrastructure\\Provider\\NotificationServiceProvider',
                'App\\Directory\\Infrastructure\\Provider\\DirectoryServiceProvider',
                'App\\Emergency\\Infrastructure\\Provider\\EmergencyServiceProvider',
                'App\\Identity\\Infrastructure\\Provider\\IdentityServiceProvider',
                'App\\Appointment\\Infrastructure\\Provider\\AppointmentServiceProvider',
                'App\\Backoffice\\Infrastructure\\Provider\\BackofficeServiceProvider',
            ]);
        }

        return self::$instance;
    }

    public static function reset(): void
    {
        self::$instance = null;
    }

    public function container(): Container
    {
        return $this->container;
    }

    public function router(): Router
    {
        return $this->router;
    }

    public function dispatchController(string $controllerClass, string $method = '__invoke'): void
    {
        $controller = $this->container->get($controllerClass);
        $controller->{$method}();
    }
}
