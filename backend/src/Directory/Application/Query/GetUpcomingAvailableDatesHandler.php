<?php

declare(strict_types=1);

namespace App\Directory\Application\Query;

use App\Directory\Domain\Repository\AvailabilityRepositoryInterface;
use DateTime;

final class GetUpcomingAvailableDatesHandler
{
    public function __construct(
        private readonly AvailabilityRepositoryInterface $availability
    ) {
    }

    /** @return list<string> */
    public function __invoke(GetUpcomingAvailableDatesQuery $query): array
    {
        $days = $this->availability->findDaysByDoctorAndHospital($query->doctorId, $query->hospitalId);
        $upcoming = [];
        foreach ($days as $day) {
            $upcoming = array_merge($upcoming, $this->nextSevenWeekdays(strtoupper($day)));
        }
        return $upcoming;
    }

    /** @return list<string> */
    private function nextSevenWeekdays(string $weekday): array
    {
        $daysOfWeek = ['SUN', 'MON', 'TUE', 'WED', 'THU', 'FRI', 'SAT'];
        $dayIndex = array_search($weekday, $daysOfWeek, true);
        if ($dayIndex === false) {
            return [];
        }

        $today = new DateTime();
        $todayIndex = (int) $today->format('w');
        $daysToAdd = ($dayIndex >= $todayIndex) ? ($dayIndex - $todayIndex) : (7 - ($todayIndex - $dayIndex));

        $dates = [];
        for ($i = 0; $i < 7; $i++) {
            $dates[] = (new DateTime())->modify("+{$daysToAdd} days")->format('Y-m-d');
            $daysToAdd += 7;
        }
        return $dates;
    }
}
