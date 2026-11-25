<?php

declare(strict_types=1);

namespace App\Chat\Presentation\Http\Controller;

use App\Chat\Application\Command\SendChatMessageCommand;
use App\Shared\Application\Bus\CommandBusInterface;

final class SendChatMessageController
{
    public function __construct(
        private readonly CommandBusInterface $commandBus
    ) {
    }

    public function __invoke(): void
    {
        if (($_SERVER['REQUEST_METHOD'] ?? 'GET') === 'POST') {
            $user = (string) ($_POST['username'] ?? '');
            $msg = (string) ($_POST['message'] ?? '');
            $this->commandBus->dispatch(new SendChatMessageCommand($user, $msg));
        }
    }
}
