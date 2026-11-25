<?php

declare(strict_types=1);

namespace App\Identity\Presentation\Http\Controller;

final class StaticIdentityPageController
{
    public function signIn(): void
    {
        readfile(__DIR__ . '/../View/Sign_In.html');
    }

    public function verify(): void
    {
        readfile(__DIR__ . '/../View/verify.html');
    }

    public function forgetPassword(): void
    {
        readfile(__DIR__ . '/../View/forget-password.html');
    }

    public function resetPassword(): void
    {
        readfile(__DIR__ . '/../View/reset-password.html');
    }

    public function addAdmin(): void
    {
        readfile(__DIR__ . '/../View/add_admin.html');
    }
}
