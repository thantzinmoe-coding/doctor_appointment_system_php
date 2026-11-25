<?php

declare(strict_types=1);

namespace App\Chat\Presentation\Http\Controller;

/**
 * Renders the Live Chat Support page view.
 */
final class ChatPageController
{
    public function __invoke(): void
    {
        require __DIR__ . '/../View/chat_box.php';
    }
}
