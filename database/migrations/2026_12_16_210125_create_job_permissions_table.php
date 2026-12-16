<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Job-level permission overrides: a grant/deny attached to a job
     * title applies to every employee holding that job, sitting
     * between the per-user override and the role default.
     */
    public function up(): void
    {
        Schema::create('job_permissions', function (Blueprint $table) {
            $table->foreignId('job_id')->constrained('jobs')->cascadeOnDelete();
            $table->string('permission_code');
            $table->boolean('granted');
            $table->timestamps();
            $table->primary(['job_id', 'permission_code']);
            $table->foreign('permission_code')->references('code')->on('permissions')->cascadeOnDelete();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('job_permissions');
    }
};
