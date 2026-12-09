<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Phase 9 — owner-supplied schema reconciliation (2026-12-09) + audit
 * columns + system activity log.
 *
 * Type corrections: the owner's drawing typed EVERY column INT (names,
 * phones, passwords, dates, addresses). The Laravel schema already
 * carried the correct types for almost all of them — see
 * PHASE9-REPORT.md for the full reconciliation table. The two genuine
 * gaps are closed here:
 *
 *  - shipment_verifications.recipient_type  (his نوع_المستلم)
 *  - customer_notifications.recipient_type (his نوع_المستلم)
 *
 * Structural resolutions (recorded in the report; the empty / malformed
 * tables never existed in this database, so there is nothing to drop):
 *  - duplicate columns (employee_id x2, branch_id x2, shipment_id x2)
 *    never existed here — one column each, as built.
 *  - the branch<->employee circle is resolved as built: employees keep
 *    branch_id, branches keep a nullable manager_employee_id.
 *  - أيامالدوام / إجازةفيالفرع / عطلةفيفرع are duplicates of
 *    working_days / holidays; the four malformed RELATIONSHIP tables
 *    are covered by holidays.branch_id / working_days.branch_id; the
 *    HAS shipment<->notification pivot is covered by the notifiable
 *    morph on customer_notifications.
 *  - trips already has source_branch_id + destination_branch_id and
 *    shipments already has sender_branch_id + receiver_branch_id
 *    (his duplicated branch_id columns); total weight / shipment count
 *    on trips are computed, not stored.
 */
return new class extends Migration
{
    /**
     * Tables that gain created_by / updated_by (nullable FK to users,
     * nullOnDelete). Drivers have no table of their own — a driver IS a
     * user (role=driver), so the users table covers them.
     *
     * @var list<string>
     */
    private array $auditedTables = [
        'shipments',
        'trips',
        'warehouse_transfers',
        'employees',
        'branches',
        'shipping_prices',
        'holidays',
        'working_days',
        'parcel_type_requests',
        'jobs',
        'users',
        'vehicles',
    ];

    public function up(): void
    {
        // Genuine type gaps from the owner's schema.
        Schema::table('shipment_verifications', function (Blueprint $table): void {
            $table->string('recipient_type', 32)->nullable()->after('recipient_phone');
        });

        Schema::table('customer_notifications', function (Blueprint $table): void {
            $table->string('recipient_type', 32)->nullable()->after('recipient_phone');
        });

        // Audit columns: WHO created / last changed each row. Nullable so
        // system-created rows (seeders, console, public registration)
        // stay valid; stamped from the authenticated user by the
        // HasAuditColumns trait on every create/update.
        foreach ($this->auditedTables as $table) {
            Schema::table($table, function (Blueprint $table): void {
                $table->foreignId('created_by')->nullable()->after('created_at')->constrained('users')->nullOnDelete();
                $table->foreignId('updated_by')->nullable()->after('created_by')->constrained('users')->nullOnDelete();
            });
        }

        // System log: EVERY operation in the system, immutable (created_at
        // only — no updated_at). Passwords, OTP codes and tokens are never
        // stored here; ActivityLogger redacts them before insert.
        Schema::create('activity_logs', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('user_id')->nullable()->constrained('users')->nullOnDelete();
            $table->string('actor_role', 32)->nullable();
            $table->string('action', 128)->index();
            $table->string('auditable_type')->nullable();
            $table->unsignedBigInteger('auditable_id')->nullable();
            $table->string('table_name', 64)->nullable()->index();
            $table->json('old_values')->nullable();
            $table->json('new_values')->nullable();
            $table->string('ip_address', 45)->nullable();
            $table->text('user_agent')->nullable();
            $table->timestamp('created_at')->useCurrent();

            $table->index(['auditable_type', 'auditable_id']);
            $table->index(['user_id', 'created_at']);
            $table->index(['action', 'created_at']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('activity_logs');

        foreach ($this->auditedTables as $table) {
            Schema::table($table, function (Blueprint $table): void {
                $table->dropConstrainedForeignId('updated_by');
                $table->dropConstrainedForeignId('created_by');
            });
        }

        Schema::table('customer_notifications', function (Blueprint $table): void {
            $table->dropColumn('recipient_type');
        });

        Schema::table('shipment_verifications', function (Blueprint $table): void {
            $table->dropColumn('recipient_type');
        });
    }
};
