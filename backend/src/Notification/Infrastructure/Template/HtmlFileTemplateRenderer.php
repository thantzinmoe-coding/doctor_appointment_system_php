<?php

declare(strict_types=1);

namespace App\Notification\Infrastructure\Template;

use App\Notification\Domain\Service\EmailTemplateRendererInterface;
use RuntimeException;

final class HtmlFileTemplateRenderer implements EmailTemplateRendererInterface
{
    public function __construct(
        private readonly string $templateDir
    ) {
    }

    public function render(string $templateName, array $variables = []): string
    {
        $safeName = basename($templateName);
        $path = rtrim($this->templateDir, '/\\') . DIRECTORY_SEPARATOR . $safeName . '.html';
        if (!is_file($path)) {
            throw new RuntimeException("Email template not found: {$path}");
        }

        $content = (string) file_get_contents($path);
        if ($variables !== []) {
            $content = str_replace(array_keys($variables), array_values($variables), $content);
        }

        return $content;
    }
}
