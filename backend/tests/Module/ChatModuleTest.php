<?php

declare(strict_types=1);

namespace Tests\Module;

use App\Chat\Application\Command\SendChatMessageCommand;
use App\Chat\Application\Query\GetChatMessagesQuery;
use App\Chat\Domain\Entity\ChatMessage;
use App\Chat\Domain\Repository\ChatMessageRepositoryInterface;
use App\Chat\Infrastructure\Provider\ChatServiceProvider;
use App\Shared\Application\Bus\CommandBusInterface;
use App\Shared\Application\Bus\QueryBusInterface;
use App\Shared\Infrastructure\Http\Kernel;
use RuntimeException;

final class ChatModuleTest
{
    public static function run(): int
    {
        $kernel = new Kernel([ChatServiceProvider::class]);
        $container = $kernel->container();

        $inMemoryRepo = new class implements ChatMessageRepositoryInterface {
            /** @var list<ChatMessage> */
            private array $items = [];

            public function save(ChatMessage $message): void
            {
                $this->items[] = new ChatMessage(
                    count($this->items) + 1,
                    $message->username(),
                    $message->message(),
                    '2026-11-18 12:00:00'
                );
            }

            public function findAllOrderedByIdDesc(): array
            {
                return array_reverse($this->items);
            }
        };

        $container->instance(ChatMessageRepositoryInterface::class, $inMemoryRepo);

        /** @var CommandBusInterface $commands */
        $commands = $container->get(CommandBusInterface::class);
        /** @var QueryBusInterface $queries */
        $queries = $container->get(QueryBusInterface::class);

        $commands->dispatch(new SendChatMessageCommand('Alice', 'Hello Doctor'));
        $commands->dispatch(new SendChatMessageCommand('Dr. Bob', 'How can I help?'));

        $messages = $queries->ask(new GetChatMessagesQuery());
        if (count($messages) !== 2) {
            throw new RuntimeException('Expected 2 chat messages');
        }
        if ($messages[0]->username !== 'Dr. Bob' || $messages[1]->username !== 'Alice') {
            throw new RuntimeException('Expected descending order of chat messages');
        }

        return 3;
    }
}
