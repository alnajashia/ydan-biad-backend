<?php

namespace App\Features\Locations\Application\UseCases;

use App\Features\Customers\Infrastructure\Persistence\Models\Branch;
use App\Features\Customers\Infrastructure\Persistence\Models\Holiday;
use App\Features\Customers\Infrastructure\Persistence\Models\WorkingDay;
use Carbon\Carbon;

/**
 * Pickup-scheduling dates for a branch: the next N days excluding
 * holidays (branch-specific + global) and closed working days. A weekday
 * with no explicit row falls back to the default week (Saturday–Thursday
 * open 08:00–16:00, Friday closed).
 *
 * @return list<array{date: string, weekday: int, open_time: string, close_time: string}>
 */
class AvailableDatesUseCase
{
    public function execute(int $branchId, int $days): array
    {
        $branch = Branch::query()->find($branchId);

        if ($branch === null) {
            abort(404);
        }

        $start = Carbon::today();
        $end = $start->copy()->addDays($days - 1);

        $holidays = $branch->holidays()
            ->whereBetween('date', [$start->toDateString(), $end->toDateString()])
            ->pluck('date')
            ->map(fn ($date): string => Carbon::parse($date)->toDateString())
            ->all();

        $globalHolidays = Holiday::query()
            ->whereNull('branch_id')
            ->whereBetween('date', [$start->toDateString(), $end->toDateString()])
            ->pluck('date')
            ->map(fn ($date): string => Carbon::parse($date)->toDateString())
            ->all();

        $holidayDates = array_unique(array_merge($holidays, $globalHolidays));

        $workingDays = $branch->workingDays()->get()->keyBy('weekday');

        $available = [];

        for ($day = $start->copy(); $day->lte($end); $day->addDay()) {
            $dateString = $day->toDateString();

            if (in_array($dateString, $holidayDates, true)) {
                continue;
            }

            $weekday = $day->dayOfWeek;
            $row = $workingDays->get($weekday);
            $schedule = $row !== null
                ? ['is_open' => $row->is_open, 'open_time' => $row->open_time, 'close_time' => $row->close_time]
                : WorkingDay::defaultFor($weekday);

            if (! $schedule['is_open']) {
                continue;
            }

            $available[] = [
                'date' => $dateString,
                'weekday' => $weekday,
                'open_time' => $schedule['open_time'] ?? '08:00',
                'close_time' => $schedule['close_time'] ?? '16:00',
            ];
        }

        return $available;
    }
}
