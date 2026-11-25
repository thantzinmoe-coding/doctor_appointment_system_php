<?php

declare(strict_types=1);

namespace App\Chat\Presentation\Http\Controller;

use App\Chat\Application\DTO\ChatMessageDto;
use App\Chat\Application\Query\GetChatMessagesQuery;
use App\Shared\Application\Bus\QueryBusInterface;

final class GetChatMessagesController
{
    public function __construct(
        private readonly QueryBusInterface $queryBus
    ) {
    }

    public function __invoke(): void
    {
        /** @var list<ChatMessageDto> $messages */
        $messages = $this->queryBus->ask(new GetChatMessagesQuery());
        foreach ($messages as $row) {
            echo '<p><strong>' . $row->username . ':</strong> ' . $row->message . '</p>';
        }
    }
}
