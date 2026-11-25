<?php

declare(strict_types=1);

namespace App\Chat\Infrastructure\Provider;

use App\Chat\Application\Command\SendChatMessageCommand;
use App\Chat\Application\Command\SendChatMessageHandler;
use App\Chat\Application\Query\GetChatMessagesHandler;
use App\Chat\Application\Query\GetChatMessagesQuery;
use App\Chat\Domain\Repository\ChatMessageRepositoryInterface;
use App\Chat\Infrastructure\Persistence\PdoChatMessageRepository;
use App\Chat\Presentation\Http\Controller\ChatPageController;
use App\Chat\Presentation\Http\Controller\GetChatMessagesController;
use App\Chat\Presentation\Http\Controller\SendChatMessageController;
use App\Shared\Application\Bus\CommandBusInterface;
use App\Shared\Application\Bus\EventBusInterface;
use App\Shared\Application\Bus\QueryBusInterface;
use App\Shared\Infrastructure\Container\Container;
use App\Shared\Infrastructure\Http\Router;
use App\Shared\Infrastructure\Persistence\PdoConnectionFactory;
use App\Shared\Infrastructure\Provider\ServiceProviderInterface;

final class ChatServiceProvider implements ServiceProviderInterface
{
    public function register(Container $container): void
    {
        $container->singleton(
            ChatMessageRepositoryInterface::class,
            static fn (Container $c) => new PdoChatMessageRepository(
                $c->get(PdoConnectionFactory::class)->chatConnection()
            )
        );

        $container->singleton(
            GetChatMessagesController::class,
            static fn (Container $c) => new GetChatMessagesController(
                $c->get(QueryBusInterface::class)
            )
        );

        $container->singleton(
            SendChatMessageController::class,
            static fn (Container $c) => new SendChatMessageController(
                $c->get(CommandBusInterface::class)
            )
        );

        $container->singleton(
            ChatPageController::class,
            static fn () => new ChatPageController()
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
            SendChatMessageCommand::class,
            static fn (SendChatMessageCommand $cmd) => (new SendChatMessageHandler(
                $container->get(ChatMessageRepositoryInterface::class)
            ))($cmd)
        );

        $queries->register(
            GetChatMessagesQuery::class,
            static fn (GetChatMessagesQuery $q) => (new GetChatMessagesHandler(
                $container->get(ChatMessageRepositoryInterface::class)
            ))($q)
        );

        $router->register('/DAS/chat', static fn () => $container->get(ChatPageController::class)());
        $router->register('/DAS/api/chat/messages', static fn () => $container->get(GetChatMessagesController::class)());
        $router->register('/DAS/api/chat/send', static fn () => $container->get(SendChatMessageController::class)());
    }
}
