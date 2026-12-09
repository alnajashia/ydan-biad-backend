<?php

namespace Database\Seeders;

use App\Features\Customers\Infrastructure\Persistence\Models\Branch;
use App\Features\Customers\Infrastructure\Persistence\Models\WorkingDay;
use Illuminate\Database\Seeder;

/**
 * Default working week for every branch: Saturday–Thursday open
 * 08:00–16:00, Friday closed. Idempotent — safe to run on every seed.
 */
class BranchScheduleSeeder extends Seeder
{
    public function run(): void
    {
        foreach (Branch::query()->pluck('id') as $branchId) {
            foreach (range(0, 6) as $weekday) {
                $defaults = WorkingDay::defaultFor($weekday);

                WorkingDay::query()->firstOrCreate(
                    ['branch_id' => $branchId, 'weekday' => $weekday],
                    $defaults,
                );
            }
        }
    }
}
