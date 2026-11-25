<?php

declare(strict_types=1);

namespace Tests\Module;

use App\Appointment\Application\Query\CountDoctorAppointmentsQuery;
use App\Backoffice\Application\DTO\HospitalDashboardOverviewDto;
use App\Backoffice\Application\DTO\SystemDashboardOverviewDto;
use App\Backoffice\Application\Query\GetHospitalDashboardOverviewHandler;
use App\Backoffice\Application\Query\GetHospitalDashboardOverviewQuery;
use App\Backoffice\Application\Query\GetSystemDashboardOverviewHandler;
use App\Backoffice\Application\Query\GetSystemDashboardOverviewQuery;
use App\Directory\Application\DTO\DoctorSummaryDto;
use App\Directory\Application\DTO\HospitalDoctorOverviewDto;
use App\Directory\Application\DTO\HospitalSummaryDto;
use App\Directory\Application\Query\GetAllHospitalsCountQuery;
use App\Directory\Application\Query\GetHospitalAvailabilitySummaryQuery;
use App\Directory\Application\Query\ListAllDoctorsBasicQuery;
use App\Directory\Application\Query\ListAllHospitalsQuery;
use App\Emergency\Application\DTO\EmergencyRequestDto;
use App\Emergency\Application\Query\ListEmergencyRequestsQuery;
use App\Emergency\Application\Query\ListHospitalEmergencyRequestsQuery;
use App\Shared\Infrastructure\Bus\InMemoryQueryBus;
use RuntimeException;

final class BackofficeModuleTest
{
    public static function run(): int
    {
        $assertions = 0;

        $queries = new InMemoryQueryBus();

        $queries->register(
            GetHospitalAvailabilitySummaryQuery::class,
            static fn (GetHospitalAvailabilitySummaryQuery $q) => [
                'totalDoctors' => 2,
                'doctors' => [
                    new HospitalDoctorOverviewDto(10, 101, 'Dr. Aye', 'Cardiology', 'Monday', '09:00-12:00'),
                    new HospitalDoctorOverviewDto(11, 102, 'Dr. Zaw', 'Neurology', 'Tuesday', '13:00-15:00'),
                ],
            ]
        );

        $queries->register(
            CountDoctorAppointmentsQuery::class,
            static fn (CountDoctorAppointmentsQuery $q) => $q->doctorId === 101 ? 3 : 1
        );

        $queries->register(
            ListHospitalEmergencyRequestsQuery::class,
            static fn (ListHospitalEmergencyRequestsQuery $q) => [
                'total' => 1,
                'requests' => [
                    new EmergencyRequestDto(
                        5,
                        'U Ba',
                        'Chest pain',
                        $q->hospitalId,
                        'Yangon',
                        'Sanchaung',
                        'Pyay Rd',
                        '16.80',
                        '96.15',
                        '2026-11-19 10:00:00'
                    ),
                ],
            ]
        );

        $hospitalHandler = new GetHospitalDashboardOverviewHandler($queries);
        $hospitalOverview = $hospitalHandler(new GetHospitalDashboardOverviewQuery(7));

        self::assertTrue($hospitalOverview instanceof HospitalDashboardOverviewDto, 'Hospital overview DTO returned');
        $assertions++;

        self::assertTrue(
            $hospitalOverview->totalDoctors === 2
            && $hospitalOverview->totalAppointments === 4
            && $hospitalOverview->totalEmergencies === 1
            && count($hospitalOverview->doctors) === 2,
            'Hospital overview aggregates Directory, Appointment, and Emergency contracts without direct SQL'
        );
        $assertions++;

        $queries->register(
            ListAllHospitalsQuery::class,
            static fn () => [
                new HospitalSummaryDto(1, 'Yangon General', 'Downtown', 'General', '09111', 4.8, 1, 'h1.jpg'),
            ]
        );
        $queries->register(GetAllHospitalsCountQuery::class, static fn () => 1);
        $queries->register(
            ListAllDoctorsBasicQuery::class,
            static fn () => [
                new DoctorSummaryDto(101, 'Dr. Aye', 'Cardiology', 'MBBS', 'Female', 20000.0, 'Bio', 'd1.jpg', '8 yrs', 'aye@das.mm'),
            ]
        );
        $queries->register(
            ListEmergencyRequestsQuery::class,
            static fn () => [
                'total' => 1,
                'requests' => [
                    new EmergencyRequestDto(5, 'U Ba', 'Chest pain', 1, 'Yangon', 'Sanchaung', 'Pyay Rd', '16.80', '96.15', '2026-11-19 10:00:00'),
                ],
            ]
        );

        $systemHandler = new GetSystemDashboardOverviewHandler($queries);
        $systemOverview = $systemHandler(new GetSystemDashboardOverviewQuery());

        self::assertTrue(
            $systemOverview instanceof SystemDashboardOverviewDto
            && $systemOverview->totalHospitals === 1
            && $systemOverview->totalDoctors === 1
            && $systemOverview->totalEmergencyRequests === 1
            && $systemOverview->doctors[0]['email'] === 'aye@das.mm',
            'System overview aggregates Directory and Emergency contracts accurately'
        );
        $assertions++;

        return $assertions;
    }

    private static function assertTrue(bool $condition, string $message): void
    {
        if (!$condition) {
            throw new RuntimeException('Assertion failed: ' . $message);
        }
    }
}
