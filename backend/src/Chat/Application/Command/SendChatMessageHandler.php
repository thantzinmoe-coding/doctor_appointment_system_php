<?php

declare(strict_types=1);

namespace App\Chat\Application\Command;

use App\Chat\Domain\Entity\ChatMessage;
use App\Chat\Domain\Repository\ChatMessageRepositoryInterface;

final class SendChatMessageHandler
{
    public function __construct(
        private readonly ChatMessageRepositoryInterface $repository
    ) {
    }

    public function __invoke(SendChatMessageCommand $command): void
    {
        $this->repository->save(new ChatMessage(
            null,
            $command->username,
            $command->message
        ));
    }
}
