<?php

declare(strict_types=1);

namespace App\Notification\Infrastructure\Mail;

use App\Notification\Domain\Service\MailerInterface;

/**
 * Brevo (Sendinblue) Transactional Email REST API mailer over HTTPS (port 443),
 * designed for Railway and cloud platforms that restrict outbound SMTP ports.
 */
final class BrevoApiMailer implements MailerInterface
{
    private const ENDPOINT = 'https://api.brevo.com/v3/smtp/email';

    public function __construct(
        private readonly string $apiKey,
        private readonly string $senderEmail,
        private readonly string $senderName = 'DAS Healthcare',
        private readonly int $timeoutSeconds = 15
    ) {
    }

    public static function fromEnvironment(): self
    {
        $apiKey = trim((string) (getenv('BREVO_API_KEY') ?: ''));
        $senderEmail = trim((string) (
            getenv('BREVO_SENDER_EMAIL')
            ?: getenv('MAIL_FROM_EMAIL')
            ?: getenv('SMTP_USER')
            ?: ''
        ));
        $senderName = trim((string) (
            getenv('BREVO_SENDER_NAME')
            ?: getenv('MAIL_FROM_NAME')
            ?: 'DAS Healthcare'
        ));

        return new self($apiKey, $senderEmail, $senderName !== '' ? $senderName : 'DAS Healthcare');
    }

    public function isConfigured(): bool
    {
        return $this->apiKey !== '' && $this->senderEmail !== '';
    }

    /**
     * Builds the Brevo v3 transactional email JSON payload.
     *
     * @return array<string, mixed>
     */
    public function buildPayload(string $recipientEmail, string $subject, string $htmlBody): array
    {
        return [
            'sender' => [
                'email' => $this->senderEmail,
                'name' => $this->senderName,
            ],
            'to' => [
                ['email' => trim($recipientEmail)],
            ],
            'subject' => $subject,
            'htmlContent' => $htmlBody,
        ];
    }

    public function send(string $recipientEmail, string $subject, string $htmlBody): bool
    {
        if (!$this->isConfigured()) {
            error_log('BrevoApiMailer error: BREVO_API_KEY and BREVO_SENDER_EMAIL must be configured.');
            return false;
        }

        if (!function_exists('curl_init')) {
            error_log('BrevoApiMailer error: PHP curl extension is not available.');
            return false;
        }

        $jsonBody = json_encode($this->buildPayload($recipientEmail, $subject, $htmlBody));
        if (!is_string($jsonBody)) {
            error_log('BrevoApiMailer error: failed to encode email payload.');
            return false;
        }

        $ch = curl_init(self::ENDPOINT);
        if ($ch === false) {
            return false;
        }

        curl_setopt_array($ch, [
            CURLOPT_POST => true,
            CURLOPT_POSTFIELDS => $jsonBody,
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_TIMEOUT => $this->timeoutSeconds,
            CURLOPT_CONNECTTIMEOUT => 10,
            CURLOPT_SSL_VERIFYPEER => true,
            CURLOPT_HTTPHEADER => [
                'accept: application/json',
                'content-type: application/json',
                'api-key: ' . $this->apiKey,
            ],
        ]);

        $responseBody = curl_exec($ch);
        $httpCode = (int) curl_getinfo($ch, CURLINFO_HTTP_CODE);
        $curlErr = curl_error($ch);
        curl_close($ch);

        if ($httpCode >= 200 && $httpCode < 300) {
            return true;
        }

        error_log(sprintf(
            'BrevoApiMailer error (HTTP %d): %s %s',
            $httpCode,
            $curlErr,
            is_string($responseBody) ? $responseBody : ''
        ));
        return false;
    }
}
