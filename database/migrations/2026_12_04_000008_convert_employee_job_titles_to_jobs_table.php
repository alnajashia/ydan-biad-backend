<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Job names seeded for the former EmployeeJobTitle enum cases.
     *
     * @var array<string, string>
     */
    private array $jobNamesByTitle = [
        'receptionist' => 'موظف استقبال',
        'warehouse_keeper' => 'أمين مخزن',
        'branch_supervisor' => 'مشرف فرع',
    ];

    public function up(): void
    {
        // The stock Laravel queue table already owns the name "jobs"; the
        // domain job-titles table takes the name (per the owner's schema)
        // and the queue table moves to "queue_jobs" (see config/queue.php).
        Schema::rename('jobs', 'queue_jobs');

        Schema::create('jobs', function (Blueprint $table) {
            $table->id();
            $table->string('name')->unique();
            $table->timestamps();
        });

        $now = now();

        foreach ($this->jobNamesByTitle as $name) {
            DB::table('jobs')->insert([
                'name' => $name,
                'created_at' => $now,
                'updated_at' => $now,
            ]);
        }

        Schema::table('employees', function (Blueprint $table) {
            $table->foreignId('job_id')->nullable()->constrained('jobs')->restrictOnDelete();
        });

        // Backfill each employee's job_id by matching its enum job_title.
        foreach ($this->jobNamesByTitle as $title => $name) {
            $jobId = DB::table('jobs')->where('name', $name)->value('id');

            DB::table('employees')
                ->where('job_title', $title)
                ->update(['job_id' => $jobId]);
        }

        // Any legacy value outside the enum becomes a job of its own name,
        // so no employee is left without a job.
        $leftoverTitles = DB::table('employees')
            ->whereNull('job_id')
            ->distinct()
            ->pluck('job_title');

        foreach ($leftoverTitles as $title) {
            $jobId = DB::table('jobs')->insertGetId([
                'name' => $title,
                'created_at' => $now,
                'updated_at' => $now,
            ]);

            DB::table('employees')
                ->where('job_title', $title)
                ->update(['job_id' => $jobId]);
        }

        Schema::table('employees', function (Blueprint $table) {
            $table->unsignedBigInteger('job_id')->nullable(false)->change();
        });

        Schema::table('employees', function (Blueprint $table) {
            $table->dropColumn('job_title');
        });
    }

    public function down(): void
    {
        Schema::table('employees', function (Blueprint $table) {
            $table->string('job_title')->nullable();
        });

        // Restore the enum value for the seeded jobs; any admin-created job
        // keeps its own name as the job_title value.
        $titlesByJobName = array_flip($this->jobNamesByTitle);

        foreach (DB::table('jobs')->pluck('name', 'id') as $jobId => $name) {
            DB::table('employees')
                ->where('job_id', $jobId)
                ->update(['job_title' => $titlesByJobName[$name] ?? $name]);
        }

        Schema::table('employees', function (Blueprint $table) {
            $table->string('job_title')->nullable(false)->change();
        });

        Schema::table('employees', function (Blueprint $table) {
            $table->dropConstrainedForeignId('job_id');
        });

        Schema::dropIfExists('jobs');

        // Hand the name back to the stock Laravel queue table.
        Schema::rename('queue_jobs', 'jobs');
    }
};
