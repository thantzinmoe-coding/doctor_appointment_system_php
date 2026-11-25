<?php

declare(strict_types=1);

namespace App\Identity\Infrastructure\Provider;

use App\Identity\Application\Command\AuthenticateCommand;
use App\Identity\Application\Command\AuthenticateHandler;
use App\Identity\Application\Command\CreateAdminCommand;
use App\Identity\Application\Command\CreateAdminHandler;
use App\Identity\Application\Command\RegisterPatientCommand;
use App\Identity\Application\Command\RegisterPatientHandler;
use App\Identity\Application\Command\RequestEmailChangeOtpCommand;
use App\Identity\Application\Command\RequestEmailChangeOtpHandler;
use App\Identity\Application\Command\RequestPasswordResetCommand;
use App\Identity\Application\Command\RequestPasswordResetHandler;
use App\Identity\Application\Command\ResendOtpCommand;
use App\Identity\Application\Command\ResendOtpHandler;
use App\Identity\Application\Command\ResetPasswordCommand;
use App\Identity\Application\Command\ResetPasswordHandler;
use App\Identity\Application\Command\UpdateProfileCommand;
use App\Identity\Application\Command\UpdateProfileHandler;
use App\Identity\Application\Command\UploadProfileImageCommand;
use App\Identity\Application\Command\UploadProfileImageHandler;
use App\Identity\Application\Command\VerifyEmailChangeOtpCommand;
use App\Identity\Application\Command\VerifyEmailChangeOtpHandler;
use App\Identity\Application\Command\VerifyOtpCommand;
use App\Identity\Application\Command\VerifyOtpHandler;
use App\Identity\Application\Query\GetUserProfileHandler;
use App\Identity\Application\Query\GetUserProfileImageHandler;
use App\Identity\Application\Query\GetUserProfileImageQuery;
use App\Identity\Application\Query\GetUserProfileQuery;
use App\Identity\Domain\Repository\AdminRepositoryInterface;
use App\Identity\Domain\Repository\UserRepositoryInterface;
use App\Identity\Domain\Service\OtpStoreInterface;
use App\Identity\Domain\Service\UserAvatarStorageInterface;
use App\Identity\Infrastructure\Cache\RedisOtpStore;
use App\Identity\Infrastructure\Persistence\PdoAdminRepository;
use App\Identity\Infrastructure\Persistence\PdoUserRepository;
use App\Identity\Infrastructure\Storage\CloudinaryUserAvatarStorage;
use App\Identity\Infrastructure\Storage\LocalUserAvatarStorage;
use App\Identity\Presentation\Http\Controller\CreateAdminController;
use App\Identity\Presentation\Http\Controller\GetUserInfoController;
use App\Identity\Presentation\Http\Controller\LoginController;
use App\Identity\Presentation\Http\Controller\LogoutController;
use App\Identity\Presentation\Http\Controller\ProfilePageController;
use App\Identity\Presentation\Http\Controller\RegisterPatientController;
use App\Identity\Presentation\Http\Controller\RequestEmailChangeOtpController;
use App\Identity\Presentation\Http\Controller\RequestPasswordResetController;
use App\Identity\Presentation\Http\Controller\ResendOtpController;
use App\Identity\Presentation\Http\Controller\ResetPasswordController;
use App\Identity\Presentation\Http\Controller\StaticIdentityPageController;
use App\Identity\Presentation\Http\Controller\UpdateProfileController;
use App\Identity\Presentation\Http\Controller\UploadProfileImageController;
use App\Identity\Presentation\Http\Controller\VerifyEmailChangeOtpController;
use App\Identity\Presentation\Http\Controller\VerifyOtpController;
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
            OtpStoreInterface::class,
            static fn (Container $c) => new RedisOtpStore(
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

        $container->singleton(RegisterPatientController::class, static fn (Container $c) => new RegisterPatientController($c->get(CommandBusInterface::class), $c->get(SessionAuthContext::class)));
        $container->singleton(VerifyOtpController::class, static fn (Container $c) => new VerifyOtpController($c->get(CommandBusInterface::class), $c->get(SessionAuthContext::class)));
        $container->singleton(ResendOtpController::class, static fn (Container $c) => new ResendOtpController($c->get(CommandBusInterface::class), $c->get(SessionAuthContext::class)));
        $container->singleton(RequestPasswordResetController::class, static fn (Container $c) => new RequestPasswordResetController($c->get(CommandBusInterface::class), $c->get(SessionAuthContext::class)));
        $container->singleton(ResetPasswordController::class, static fn (Container $c) => new ResetPasswordController($c->get(CommandBusInterface::class)));
        $container->singleton(LoginController::class, static fn (Container $c) => new LoginController($c->get(CommandBusInterface::class), $c->get(SessionAuthContext::class)));
        $container->singleton(LogoutController::class, static fn (Container $c) => new LogoutController($c->get(SessionAuthContext::class)));
        $container->singleton(ProfilePageController::class, static fn (Container $c) => new ProfilePageController($c->get(QueryBusInterface::class), $c->get(SessionAuthContext::class)));
        $container->singleton(GetUserInfoController::class, static fn (Container $c) => new GetUserInfoController($c->get(QueryBusInterface::class), $c->get(SessionAuthContext::class)));
        $container->singleton(UpdateProfileController::class, static fn (Container $c) => new UpdateProfileController($c->get(CommandBusInterface::class), $c->get(SessionAuthContext::class)));
        $container->singleton(RequestEmailChangeOtpController::class, static fn (Container $c) => new RequestEmailChangeOtpController($c->get(CommandBusInterface::class), $c->get(SessionAuthContext::class)));
        $container->singleton(VerifyEmailChangeOtpController::class, static fn (Container $c) => new VerifyEmailChangeOtpController($c->get(CommandBusInterface::class), $c->get(SessionAuthContext::class)));
        $container->singleton(UploadProfileImageController::class, static fn (Container $c) => new UploadProfileImageController($c->get(CommandBusInterface::class), $c->get(SessionAuthContext::class)));
        $container->singleton(CreateAdminController::class, static fn (Container $c) => new CreateAdminController($c->get(CommandBusInterface::class)));
        $container->singleton(StaticIdentityPageController::class, static fn () => new StaticIdentityPageController());
    }

    public function boot(
        Container $container,
        Router $router,
        CommandBusInterface $commands,
        QueryBusInterface $queries,
        EventBusInterface $events
    ): void {
        $commands->register(RegisterPatientCommand::class, static fn (RegisterPatientCommand $cmd) => (new RegisterPatientHandler($container->get(UserRepositoryInterface::class), $container->get(OtpStoreInterface::class), $events))($cmd));
        $commands->register(VerifyOtpCommand::class, static fn (VerifyOtpCommand $cmd) => (new VerifyOtpHandler($container->get(UserRepositoryInterface::class), $container->get(OtpStoreInterface::class), $events))($cmd));
        $commands->register(ResendOtpCommand::class, static fn (ResendOtpCommand $cmd) => (new ResendOtpHandler($container->get(UserRepositoryInterface::class), $container->get(OtpStoreInterface::class), $events))($cmd));
        $commands->register(RequestPasswordResetCommand::class, static fn (RequestPasswordResetCommand $cmd) => (new RequestPasswordResetHandler($container->get(UserRepositoryInterface::class), $container->get(OtpStoreInterface::class), $events))($cmd));
        $commands->register(ResetPasswordCommand::class, static fn (ResetPasswordCommand $cmd) => (new ResetPasswordHandler($container->get(UserRepositoryInterface::class), $container->get(OtpStoreInterface::class)))($cmd));
        $commands->register(AuthenticateCommand::class, static fn (AuthenticateCommand $cmd) => (new AuthenticateHandler($container->get(UserRepositoryInterface::class), $container->get(AdminRepositoryInterface::class), $queries))($cmd));
        $commands->register(UpdateProfileCommand::class, static fn (UpdateProfileCommand $cmd) => (new UpdateProfileHandler($container->get(UserRepositoryInterface::class), $container->get(AdminRepositoryInterface::class), $queries, $container->get(OtpStoreInterface::class), $events))($cmd));
        $commands->register(RequestEmailChangeOtpCommand::class, static fn (RequestEmailChangeOtpCommand $cmd) => (new RequestEmailChangeOtpHandler($container->get(UserRepositoryInterface::class), $container->get(AdminRepositoryInterface::class), $queries, $container->get(OtpStoreInterface::class), $events))($cmd));
        $commands->register(VerifyEmailChangeOtpCommand::class, static fn (VerifyEmailChangeOtpCommand $cmd) => (new VerifyEmailChangeOtpHandler($container->get(OtpStoreInterface::class)))($cmd));
        $commands->register(UploadProfileImageCommand::class, static fn (UploadProfileImageCommand $cmd) => (new UploadProfileImageHandler($container->get(UserRepositoryInterface::class), $container->get(UserAvatarStorageInterface::class)))($cmd));
        $commands->register(CreateAdminCommand::class, static fn (CreateAdminCommand $cmd) => (new CreateAdminHandler($container->get(AdminRepositoryInterface::class)))($cmd));

        $queries->register(GetUserProfileImageQuery::class, static fn (GetUserProfileImageQuery $q) => (new GetUserProfileImageHandler($container->get(UserRepositoryInterface::class)))($q));
        $queries->register(GetUserProfileQuery::class, static fn (GetUserProfileQuery $q) => (new GetUserProfileHandler($container->get(UserRepositoryInterface::class)))($q));

        $pages = $container->get(StaticIdentityPageController::class);
        $router->register('/DAS/login', static fn () => $pages->signIn());
        $router->register('/DAS/verify', static fn () => $pages->verify());
        $router->register('/DAS/forget-password', static fn () => $pages->forgetPassword());
        $router->register('/DAS/reset-password', static fn () => $pages->resetPassword());
        $router->register('/DAS/add_admin', static fn () => $pages->addAdmin());
        $router->register('/DAS/profile', static fn () => $container->get(ProfilePageController::class)());

        // API / action endpoints
        $router->register('/DAS/api/auth/register', static fn () => $container->get(RegisterPatientController::class)());
        $router->register('/DAS/api/auth/login', static fn () => $container->get(LoginController::class)());
        $router->register('/DAS/api/auth/logout', static fn () => $container->get(LogoutController::class)());
        $router->register('/DAS/api/auth/verify-otp', static fn () => $container->get(VerifyOtpController::class)());
        $router->register('/DAS/api/auth/resend-otp', static fn () => $container->get(ResendOtpController::class)());
        $router->register('/DAS/api/auth/request-password-reset', static fn () => $container->get(RequestPasswordResetController::class)());
        $router->register('/DAS/api/auth/reset-password', static fn () => $container->get(ResetPasswordController::class)());
        $router->register('/DAS/api/profile/info', static fn () => $container->get(GetUserInfoController::class)());
        $router->register('/DAS/api/profile/update', static fn () => $container->get(UpdateProfileController::class)());
        $router->register('/DAS/api/profile/send-email-otp', static fn () => $container->get(RequestEmailChangeOtpController::class)());
        $router->register('/DAS/api/profile/verify-email-otp', static fn () => $container->get(VerifyEmailChangeOtpController::class)());
        $router->register('/DAS/api/profile/upload-image', static fn () => $container->get(UploadProfileImageController::class)());
        $router->register('/DAS/api/admin/create', static fn () => $container->get(CreateAdminController::class)());
    }
}
