<?php

declare(strict_types=1);

namespace App\Chat\Application\Query;

use App\Chat\Application\DTO\ChatMessageDto;
use App\Chat\Domain\Repository\ChatMessageRepositoryInterface;

final class GetChatMessagesHandler
{
    public function __construct(
        private readonly ChatMessageRepositoryInterface $repository
    ) {
    }

    /** @return list<ChatMessageDto> */
    public function __invoke(GetChatMessagesQuery $query): array
    {
        $dtos = [];
        foreach ($this->repository->findAllOrderedByIdDesc() as $entity) {
            $dtos[] = new ChatMessageDto(
                $entity->id() ?? 0,
                $entity->username(),
                $entity->message(),
                $entity->createdAt()
            );
        }
        return $dtos;
    }
}
