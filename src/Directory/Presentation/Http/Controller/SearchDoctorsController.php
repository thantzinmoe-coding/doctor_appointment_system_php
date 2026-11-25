<?php

declare(strict_types=1);

namespace App\Directory\Presentation\Http\Controller;

use App\Directory\Application\Query\SearchDoctorsQuery;
use App\Shared\Application\Bus\QueryBusInterface;
use App\Shared\Infrastructure\Http\SessionAuthContext;

final class SearchDoctorsController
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
        $search = isset($_POST['search']) ? trim((string) $_POST['search']) : '';
        $jobType = isset($_POST['job_type']) ? trim((string) $_POST['job_type']) : 'All';
        $gender = isset($_POST['gender']) ? trim((string) $_POST['gender']) : 'All';

        $doctors = $this->queries->ask(new SearchDoctorsQuery($search, $jobType, $gender));
        if ($doctors !== []) {
            require __DIR__ . '/../View/doctor_cards.php';
        } else {
            echo '<div class="col-12"><div class="das-empty-state"><i class="fa-solid fa-user-doctor"></i><p class="mb-0 fw-semibold" data-i18n="doc_no_results">No doctors matched your criteria.</p></div></div>';
        }
    }
}
