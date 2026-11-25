<?php

declare(strict_types=1);

namespace App\Chat\Domain\Repository;

use App\Chat\Domain\Entity\ChatMessage;

interface ChatMessageRepositoryInterface
{
    public function save(ChatMessage $message): void;

    /** @return list<ChatMessage> */
    public function findAllOrderedByIdDesc(): array;
}
