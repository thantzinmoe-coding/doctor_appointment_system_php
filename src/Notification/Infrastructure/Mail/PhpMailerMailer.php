<?php

declare(strict_types=1);

namespace App\Notification\Infrastructure\Mail;

use App\Notification\Domain\Service\MailerInterface;
use PHPMailer\PHPMailer\Exception;
use PHPMailer\PHPMailer\PHPMailer;

final class PhpMailerMailer implements MailerInterface
{
    public function send(string $recipientEmail, string $subject, string $htmlBody): bool
    {
        $smtpUser = trim((string) (getenv('SMTP_USER') ?: ''));
        $smtpPass = trim((string) (getenv('SMTP_PASS') ?: ''));
        if ($smtpUser === '' || $smtpPass === '') {
            error_log('Mailer Error: SMTP_USER and SMTP_PASS environment variables are not configured.');
            return false;
        }

        $mail = new PHPMailer(true);

        try {
            $mail->SMTPDebug = 0;
            $mail->isSMTP();
            $mail->Host = getenv('SMTP_HOST') ?: 'smtp.gmail.com';
            $mail->SMTPAuth = true;
            $mail->Username = $smtpUser;
            $mail->Password = $smtpPass;
            $mail->SMTPSecure = getenv('SMTP_SECURE') ?: 'tls';
            $mail->Port = (int) (getenv('SMTP_PORT') ?: 587);

            $fromEmail = trim((string) (getenv('MAIL_FROM_EMAIL') ?: $smtpUser));
            $fromName = trim((string) (getenv('MAIL_FROM_NAME') ?: 'DAS Healthcare'));
            $mail->setFrom($fromEmail, $fromName);
            $mail->addAddress($recipientEmail);

            $mail->isHTML(true);
            $mail->Subject = $subject;
            $mail->Body = $htmlBody;

            $mail->send();
            return true;
        } catch (Exception $e) {
            error_log("Mailer Error: {$mail->ErrorInfo}");
            return false;
        }
    }
}
