<?php

declare(strict_types=1);

namespace App\Directory\Presentation\Http\Controller;

use App\Directory\Application\Query\FilterDoctorsQuery;
use App\Shared\Application\Bus\QueryBusInterface;
use App\Shared\Infrastructure\Http\SessionAuthContext;

final class FilterDoctorsController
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
        $jobType = isset($_POST['job_type']) ? trim((string) $_POST['job_type']) : 'All';
        $gender = isset($_POST['gender']) ? trim((string) $_POST['gender']) : 'All';
        $search = isset($_POST['search']) ? trim((string) $_POST['search']) : '';

        $doctors = $search !== ''
            ? $this->queries->ask(new \App\Directory\Application\Query\SearchDoctorsQuery($search, $jobType, $gender))
            : $this->queries->ask(new FilterDoctorsQuery($jobType, $gender));
        if ($doctors !== []) {
            require __DIR__ . '/../View/doctor_cards.php';
        } else {
            echo '<div class="col-12"><div class="das-empty-state"><i class="fa-solid fa-filter-circle-xmark"></i><p class="mb-0 fw-semibold" data-i18n="doc_no_results">No doctors matched your criteria.</p></div></div>';
        }
    }
}
