<?php

declare(strict_types=1);

namespace App\Appointment\Presentation\Http\Controller;

use App\Appointment\Application\Query\ListPatientAppointmentsQuery;
use App\Identity\Application\Query\GetUserProfileImageQuery;
use App\Shared\Application\Bus\QueryBusInterface;
use App\Shared\Application\Support\MediaUrl;
use App\Shared\Infrastructure\Http\SessionAuthContext;

final class MyAppointmentsPageController
{
    public function __construct(
        private readonly QueryBusInterface $queries,
        private readonly SessionAuthContext $auth
    ) {
    }

    public function __invoke(): void
    {
        if (!$this->auth->isLoggedIn()) {
            header('Location: /DAS/login');
            exit();
        }

        $isLoggedIn = true;
        $userEmail = $this->auth->email() ?? '';
        $profileImage = '/DAS/uploads/bx-user-circle.svg';

        $userId = $this->auth->userId();
        if ($userId !== null) {
            $img = $this->queries->ask(new GetUserProfileImageQuery($userId));
            if (is_string($img) && $img !== '') {
                $profileImage = MediaUrl::resolve($img);
            }
        }

        $appointments = $this->queries->ask(new ListPatientAppointmentsQuery($userEmail));
        require __DIR__ . '/../View/view_appointment.php';
    }
}
