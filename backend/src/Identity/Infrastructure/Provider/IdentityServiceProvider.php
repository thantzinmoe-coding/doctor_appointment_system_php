<?php

declare(strict_types=1);

namespace App\Identity\Infrastructure\Provider;

use App\Identity\Application\Command\AuthenticateCommand;
use App\Identity\Application\Command\AuthenticateHandler;
use App\Identity\Application\Command\CreateAdminCommand;
use App\Identity\Application\Command\CreateAdminHandler;
use App\Identity\Application\Command\RegisterPatientCommand;
use App\Identity\Application\Command\RegisterPatientHandler;
use App\Identity\Application\Command\ResetPasswordCommand;
use App\Identity\Application\Command\ResetPasswordHandler;
use App\Identity\Application\Command\UpdateProfileCommand;
use App\Identity\Application\Command\UpdateProfileHandler;
use App\Identity\Application\Command\UploadProfileImageCommand;
use App\Identity\Application\Command\UploadProfileImageHandler;
use App\Identity\Application\Query\GetUserProfileHandler;
use App\Identity\Application\Query\GetUserProfileImageHandler;
use App\Identity\Application\Query\GetUserProfileImageQuery;
use App\Identity\Application\Query\GetUserProfileQuery;
use App\Identity\Domain\Repository\AdminRepositoryInterface;
use App\Identity\Domain\Repository\UserRepositoryInterface;
use App\Identity\Domain\Service\RefreshTokenStoreInterface;
use App\Identity\Domain\Service\UserAvatarStorageInterface;
use App\Identity\Infrastructure\Cache\RedisRefreshTokenStore;
use App\Identity\Infrastructure\Persistence\PdoAdminRepository;
use App\Identity\Infrastructure\Persistence\PdoUserRepository;
use App\Identity\Infrastructure\Storage\CloudinaryUserAvatarStorage;
use App\Identity\Infrastructure\Storage\LocalUserAvatarStorage;
use App\Identity\Presentation\Http\Controller\CreateAdminController;
use App\Identity\Presentation\Http\Controller\GetUserInfoController;
use App\Identity\Presentation\Http\Controller\LoginController;
use App\Identity\Presentation\Http\Controller\LogoutController;
use App\Identity\Presentation\Http\Controller\MeController;
use App\Identity\Presentation\Http\Controller\RefreshTokenController;
use App\Identity\Presentation\Http\Controller\RegisterPatientController;
use App\Identity\Presentation\Http\Controller\ResetPasswordController;
use App\Identity\Presentation\Http\Controller\UpdateProfileController;
use App\Identity\Presentation\Http\Controller\UploadProfileImageController;
use App\Identity\Presentation\Http\Support\AuthResponseBuilder;
use App\Shared\Application\Bus\CommandBusInterface;
use App\Shared\Application\Bus\EventBusInterface;
use App\Shared\Application\Bus\QueryBusInterface;
use App\Shared\Infrastructure\Cache\RedisClient;
use App\Shared\Infrastructure\Container\Container;
use App\Shared\Infrastructure\Http\JsonRequest;
use App\Shared\Infrastructure\Http\JwtAuthContext;
use App\Shared\Infrastructure\Http\JwtService;
use App\Shared\Infrastructure\Http\Router;
use App\Shared\Infrastructure\Persistence\PdoConnectionFactory;
use App\Shared\Infrastructure\Provider\ServiceProviderInterface;
use App\Shared\Infrastructure\Storage\CloudinaryClient;

final class IdentityServiceProvider implements ServiceProviderInterface
{
    public function register(Container $container): void
    {
        $container->singleton(
            UserRepositoryInterface::class,
            static fn (Container $c) => new PdoUserRepository(
                $c->get(PdoConnectionFactory::class)->defaultConnection()
            )
        );

        $container->singleton(
            AdminRepositoryInterface::class,
            static fn (Container $c) => new PdoAdminRepository(
                $c->get(PdoConnectionFactory::class)->defaultConnection()
            )
        );

        $container->singleton(
            RefreshTokenStoreInterface::class,
            static fn (Container $c) => new RedisRefreshTokenStore(
                $c->get(RedisClient::class)
            )
        );

        $container->singleton(
            UserAvatarStorageInterface::class,
            static function (Container $c): UserAvatarStorageInterface {
                /** @var CloudinaryClient $cloudinary */
                $cloudinary = $c->get(CloudinaryClient::class);
                if ($cloudinary->isConfigured()) {
                    return new CloudinaryUserAvatarStorage($cloudinary, 'users');
                }
                return new LocalUserAvatarStorage(dirname(__DIR__, 4) . '/public/uploads');
            }
        );

        $container->singleton(
            AuthResponseBuilder::class,
            static fn (Container $c) => new AuthResponseBuilder(
                $c->get(JwtService::class),
                $c->get(JwtAuthContext::class),
                $c->get(RefreshTokenStoreInterface::class),
                $c->get(UserRepositoryInterface::class),
                $c->get(AdminRepositoryInterface::class),
                $c->get(QueryBusInterface::class)
            )
        );

        $container->singleton(RegisterPatientController::class, static fn (Container $c) => new RegisterPatientController($c->get(CommandBusInterface::class), $c->get(JsonRequest::class), $c->get(AuthResponseBuilder::class)));
        $container->singleton(ResetPasswordController::class, static fn (Container $c) => new ResetPasswordController($c->get(CommandBusInterface::class), $c->get(JsonRequest::class)));
        $container->singleton(LoginController::class, static fn (Container $c) => new LoginController($c->get(CommandBusInterface::class), $c->get(JsonRequest::class), $c->get(AuthResponseBuilder::class)));
        $container->singleton(RefreshTokenController::class, static fn (Container $c) => new RefreshTokenController($c->get(JwtService::class), $c->get(JwtAuthContext::class), $c->get(RefreshTokenStoreInterface::class), $c->get(AuthResponseBuilder::class)));
        $container->singleton(LogoutController::class, static fn (Container $c) => new LogoutController($c->get(JwtService::class), $c->get(JwtAuthContext::class), $c->get(RefreshTokenStoreInterface::class)));
        $container->singleton(MeController::class, static fn (Container $c) => new MeController($c->get(JwtAuthContext::class), $c->get(AuthResponseBuilder::class)));
        $container->singleton(GetUserInfoController::class, static fn (Container $c) => new GetUserInfoController($c->get(QueryBusInterface::class), $c->get(JwtAuthContext::class)));
        $container->singleton(UpdateProfileController::class, static fn (Container $c) => new UpdateProfileController($c->get(CommandBusInterface::class), $c->get(JwtAuthContext::class), $c->get(JsonRequest::class), $c->get(JwtService::class), $c->get(AuthResponseBuilder::class)));
        $container->singleton(UploadProfileImageController::class, static fn (Container $c) => new UploadProfileImageController($c->get(CommandBusInterface::class), $c->get(JwtAuthContext::class)));
        $container->singleton(CreateAdminController::class, static fn (Container $c) => new CreateAdminController($c->get(CommandBusInterface::class), $c->get(JwtAuthContext::class), $c->get(JsonRequest::class)));
    }

    public function boot(
        Container $container,
        Router $router,
        CommandBusInterface $commands,
        QueryBusInterface $queries,
        EventBusInterface $events
    ): void {
        $commands->register(RegisterPatientCommand::class, static fn (RegisterPatientCommand $cmd) => (new RegisterPatientHandler($container->get(UserRepositoryInterface::class), $container->get(AdminRepositoryInterface::class), $queries, $events))($cmd));
        $commands->register(ResetPasswordCommand::class, static fn (ResetPasswordCommand $cmd) => (new ResetPasswordHandler($container->get(UserRepositoryInterface::class)))($cmd));
        $commands->register(AuthenticateCommand::class, static fn (AuthenticateCommand $cmd) => (new AuthenticateHandler($container->get(UserRepositoryInterface::class), $container->get(AdminRepositoryInterface::class), $queries))($cmd));
        $commands->register(UpdateProfileCommand::class, static fn (UpdateProfileCommand $cmd) => (new UpdateProfileHandler($container->get(UserRepositoryInterface::class), $container->get(AdminRepositoryInterface::class), $queries, $events))($cmd));
        $commands->register(UploadProfileImageCommand::class, static fn (UploadProfileImageCommand $cmd) => (new UploadProfileImageHandler($container->get(UserRepositoryInterface::class), $container->get(UserAvatarStorageInterface::class)))($cmd));
        $commands->register(CreateAdminCommand::class, static fn (CreateAdminCommand $cmd) => (new CreateAdminHandler($container->get(AdminRepositoryInterface::class)))($cmd));

        $queries->register(GetUserProfileImageQuery::class, static fn (GetUserProfileImageQuery $q) => (new GetUserProfileImageHandler($container->get(UserRepositoryInterface::class)))($q));
        $queries->register(GetUserProfileQuery::class, static fn (GetUserProfileQuery $q) => (new GetUserProfileHandler($container->get(UserRepositoryInterface::class)))($q));

        $router->post('/api/auth/register', static fn () => $container->get(RegisterPatientController::class)());
        $router->post('/api/auth/login', static fn () => $container->get(LoginController::class)());
        $router->post('/api/auth/refresh', static fn () => $container->get(RefreshTokenController::class)());
        $router->post('/api/auth/logout', static fn () => $container->get(LogoutController::class)());
        $router->get('/api/auth/me', static fn () => $container->get(MeController::class)());
        $router->post('/api/auth/reset-password', static fn () => $container->get(ResetPasswordController::class)());

        $router->get('/api/profile', static fn () => $container->get(GetUserInfoController::class)());
        $router->put('/api/profile', static fn () => $container->get(UpdateProfileController::class)());
        $router->post('/api/profile/avatar', static fn () => $container->get(UploadProfileImageController::class)());

        $router->post('/api/admin/users', static fn () => $container->get(CreateAdminController::class)());
    }
}
