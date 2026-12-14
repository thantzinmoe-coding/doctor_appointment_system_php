<?php

declare(strict_types=1);

namespace App\Notification\Domain\Service;

interface MailerInterface
{
    public function send(string $recipientEmail, string $subject, string $htmlBody): bool;
}
