<?php

declare(strict_types=1);

namespace App\Directory\Presentation\Http\Controller;

final class AddDoctorPageController
{
    public function __invoke(): void
    {
        readfile(__DIR__ . '/../View/add_doctor_page.html');
    }
}
