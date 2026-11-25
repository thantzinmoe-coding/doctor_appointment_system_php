<?php

declare(strict_types=1);

namespace App\Directory\Presentation\Http\Controller;

use App\Directory\Application\Query\ListDoctorsPaginatedQuery;
use App\Shared\Application\Bus\QueryBusInterface;
use App\Shared\Infrastructure\Http\SessionAuthContext;

final class GetDoctorsController
{
    public function __construct(
        private readonly QueryBusInterface $queries,
        private readonly SessionAuthContext $auth
    ) {
    }

    public function __invoke(): void
    {
        $isLoggedIn = $this->auth->isLoggedIn();
        $userEmail = $this->auth->email() ?? '';
        $offset = isset($_POST['offset']) ? (int) $_POST['offset'] : 0;

        $doctors = $this->queries->ask(new ListDoctorsPaginatedQuery(20, $offset));
        if ($doctors !== []) {
            require __DIR__ . '/../View/doctor_cards.php';
        } else {
            echo '';
        }
    }
}
