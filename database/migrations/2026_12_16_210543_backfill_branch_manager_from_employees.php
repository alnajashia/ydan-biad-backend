<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

/**
 * Branch manager sync: the employee record (job «مدير فرع» +
 * branch_id) is the source of truth and branches.manager_employee_id
 * its synced cache. Backfill branches whose manager was assigned
 * from the employees screen before the sync existed (column null).
 */
return new class extends Migration
{
    public function up(): void
    {
        $jobId = DB::table('jobs')->where('name', 'مدير فرع')->value('id');

        if ($jobId === null) {
            return;
        }

        DB::table('branches')
            ->whereNull('manager_employee_id')
            ->orderBy('id')
            ->each(function (object $branch) use ($jobId): void {
                $employeeId = DB::table('employees')
                    ->where('branch_id', $branch->id)
                    ->where('job_id', $jobId)
                    ->orderBy('id')
                    ->value('id');

                if ($employeeId !== null) {
                    DB::table('branches')
                        ->where('id', $branch->id)
                        ->update(['manager_employee_id' => $employeeId]);
                }
            });
    }

    public function down(): void
    {
        // Backfill only; nothing to undo.
    }
};
