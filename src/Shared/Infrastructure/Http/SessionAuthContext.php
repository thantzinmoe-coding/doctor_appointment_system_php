<?php

declare(strict_types=1);

namespace App\Shared\Infrastructure\Http;

final class SessionAuthContext
{
    public function ensureStarted(): void
    {
        if (session_status() === PHP_SESSION_NONE && !headers_sent()) {
            $isHttps = (!empty($_SERVER['HTTPS']) && strtolower((string) $_SERVER['HTTPS']) !== 'off')
                || strtolower((string) ($_SERVER['HTTP_X_FORWARDED_PROTO'] ?? '')) === 'https';

            session_set_cookie_params([
                'lifetime' => 0,
                'path' => '/',
                'secure' => $isHttps,
                'httponly' => true,
                'samesite' => 'Lax',
            ]);
            session_start();
        }
    }

    public function isLoggedIn(): bool
    {
        $this->ensureStarted();
        return isset($_SESSION['loggedin']) && (bool) $_SESSION['loggedin'] === true;
    }

    public function userId(): ?int
    {
        $this->ensureStarted();
        return isset($_SESSION['user_id']) ? (int) $_SESSION['user_id'] : null;
    }

    public function doctorId(): ?int
    {
        $this->ensureStarted();
        return isset($_SESSION['doctor_id']) ? (int) $_SESSION['doctor_id'] : null;
    }

    public function hospitalId(): ?int
    {
        $this->ensureStarted();
        return isset($_SESSION['hospital_id']) ? (int) $_SESSION['hospital_id'] : null;
    }

    public function email(): ?string
    {
        $this->ensureStarted();
        return isset($_SESSION['email']) ? (string) $_SESSION['email'] : null;
    }

    public function loginPatient(int $userId, string $email): void
    {
        $this->ensureStarted();
        $_SESSION['email'] = $email;
        $_SESSION['loggedin'] = true;
        $_SESSION['user_id'] = $userId;
    }

    public function loginDoctor(int $doctorId, string $email): void
    {
        $this->ensureStarted();
        $_SESSION['email'] = $email;
        $_SESSION['loggedin'] = true;
        $_SESSION['doctor_id'] = $doctorId;
    }

    public function loginAdmin(string $email, string $role, ?int $hospitalId = null): void
    {
        $this->ensureStarted();
        $_SESSION['email'] = $email;
        $_SESSION['loggedin'] = true;
        if ($role === 'hospital' && $hospitalId !== null) {
            $_SESSION['hospital_id'] = $hospitalId;
        }
    }

    public function markLoggedInFlag(): void
    {
        $this->ensureStarted();
        $_SESSION['loggedin'] = true;
    }

    public function setPendingRegistration(int $userId, string $email): void
    {
        $this->ensureStarted();
        $_SESSION['email'] = $email;
        $_SESSION['user_id'] = $userId;
    }

    public function setOtpContentMode(string $mode): void
    {
        $this->ensureStarted();
        $_SESSION['content'] = $mode;
    }

    public function setEmail(string $email): void
    {
        $this->ensureStarted();
        $_SESSION['email'] = $email;
    }

    public function destroy(): void
    {
        $this->ensureStarted();
        $_SESSION = [];
        if (session_status() === PHP_SESSION_ACTIVE) {
            session_destroy();
        }
    }
}
