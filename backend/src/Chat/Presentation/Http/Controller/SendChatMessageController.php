<?php

declare(strict_types=1);

namespace App\Chat\Presentation\Http\Controller;

use App\Chat\Application\Command\SendChatMessageCommand;
use App\Shared\Application\Bus\CommandBusInterface;
use App\Shared\Infrastructure\Http\JsonRequest;
use App\Shared\Infrastructure\Http\JsonResponse;

final class SendChatMessageController
{
    public function __construct(
        private readonly CommandBusInterface $commandBus,
        private readonly JsonRequest $request
    ) {
    }

    public function __invoke(): void
    {
        $user = $this->request->trimmed('username');
        $msg = $this->request->trimmed('message');

        if ($user === '' || $msg === '') {
            JsonResponse::error('Username and message are required.', 400);
            return;
        }

        $this->commandBus->dispatch(new SendChatMessageCommand($user, $msg));
        JsonResponse::send([
            'status' => 'success',
            'message' => 'Message sent.',
        ], 201);
    }
}
