<?php

declare(strict_types=1);

namespace App\Backoffice\Presentation\Http\Controller;

final class SystemSelectionPageController
{
    public function __invoke(): void
    {
        require dirname(__DIR__) . '/View/select_registration.html';
    }
}
