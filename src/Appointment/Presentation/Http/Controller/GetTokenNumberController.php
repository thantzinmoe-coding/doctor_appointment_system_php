<?php

declare(strict_types=1);

namespace App\Appointment\Presentation\Http\Controller;

use App\Appointment\Application\Query\GetIssuedTokensQuery;
use App\Shared\Application\Bus\QueryBusInterface;

final class GetTokenNumberController
{
    public function __construct(
        private readonly QueryBusInterface $queries
    ) {
    }

    public function __invoke(): void
    {
        if (($_SERVER['REQUEST_METHOD'] ?? 'GET') === 'GET') {
            $doctorId = (int) ($_GET['doctor_id'] ?? 0);
            $hospitalId = (int) ($_GET['hospital_id'] ?? 0);
            $tokens = $this->queries->ask(new GetIssuedTokensQuery($doctorId, $hospitalId));
            echo json_encode($tokens);
        }
    }
}
