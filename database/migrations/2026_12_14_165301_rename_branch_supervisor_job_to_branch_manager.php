<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

/**
 * Ahmed's naming: the job is «مدير فرع» everywhere, never «مشرف فرع».
 * Renames the seeded job row; if a «مدير فرع» row already exists,
 * employees move to it and the old row is removed.
 */
return new class extends Migration
{
    public function up(): void
    {
        $old = DB::table('jobs')->where('name', 'مشرف فرع')->first();

        if ($old === null) {
            return;
        }

        $existing = DB::table('jobs')->where('name', 'مدير فرع')->first();

        if ($existing !== null) {
            DB::table('employees')->where('job_id', $old->id)->update(['job_id' => $existing->id]);
            DB::table('jobs')->where('id', $old->id)->delete();

            return;
        }

        DB::table('jobs')->where('id', $old->id)->update(['name' => 'مدير فرع']);
    }

    public function down(): void
    {
        DB::table('jobs')->where('name', 'مدير فرع')->update(['name' => 'مشرف فرع']);
    }
};
