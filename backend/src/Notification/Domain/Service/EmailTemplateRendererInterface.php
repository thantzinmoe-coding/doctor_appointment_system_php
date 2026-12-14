<?php

declare(strict_types=1);

namespace App\Notification\Domain\Service;

interface EmailTemplateRendererInterface
{
    /** @param array<string, string> $variables */
    public function render(string $templateName, array $variables = []): string;
}
