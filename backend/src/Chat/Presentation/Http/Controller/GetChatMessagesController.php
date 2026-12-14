<?php

declare(strict_types=1);

namespace App\Chat\Presentation\Http\Controller;

use App\Chat\Application\DTO\ChatMessageDto;
use App\Chat\Application\Query\GetChatMessagesQuery;
use App\Shared\Application\Bus\QueryBusInterface;
use App\Shared\Infrastructure\Http\JsonResponse;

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

        $payload = array_map(static fn (ChatMessageDto $m) => [
            'id' => $m->id,
            'username' => $m->username,
            'message' => $m->message,
            'created_at' => $m->createdAt,
        ], $messages);

        JsonResponse::send([
            'status' => 'success',
            'messages' => $payload,
        ]);
    }
}
