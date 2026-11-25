<?php

declare(strict_types=1);

namespace App\Chat\Application\Command;

final class SendChatMessageCommand
{
    public function __construct(
        public readonly string $username,
        public readonly string $message
    ) {
    }
}
