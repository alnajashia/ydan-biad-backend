<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Add missing foreign-key and composite query indexes.
     *
     * PostgreSQL (unlike MySQL InnoDB) does NOT automatically index
     * foreign key columns, and composite indexes accelerate both
     * PostgreSQL and MySQL (Laragon) dashboards, search, and filters.
     */
    public function up(): void
    {
        Schema::table('shipments', function (Blueprint $table): void {
            $table->index(['customer_id', 'status'], 'shipments_customer_status_idx');
            $table->index(['customer_id', 'created_at'], 'shipments_customer_created_idx');
            $table->index(['sender_branch_id', 'status'], 'shipments_sender_branch_status_idx');
            $table->index(['receiver_branch_id', 'status'], 'shipments_receiver_branch_status_idx');
            $table->index('pickup_courier_id', 'shipments_pickup_courier_idx');
            $table->index('delivery_courier_id', 'shipments_delivery_courier_idx');
            $table->index('pickup_assigned_branch_id', 'shipments_pickup_assigned_branch_idx');
            $table->index('pickup_district_id', 'shipments_pickup_district_idx');
            $table->index('pickup_city_id', 'shipments_pickup_city_idx');
            $table->index('created_by_employee_id', 'shipments_created_by_employee_idx');
            $table->index('created_at', 'shipments_created_at_idx');
        });

        Schema::table('parcels', function (Blueprint $table): void {
            $table->index('shipment_id', 'parcels_shipment_id_idx');
            $table->index('parcel_type_id', 'parcels_parcel_type_id_idx');
        });

        Schema::table('shipment_schedules', function (Blueprint $table): void {
            $table->index('shipment_id', 'shipment_schedules_shipment_id_idx');
        });

        Schema::table('shipment_verifications', function (Blueprint $table): void {
            $table->index(['shipment_id', 'verification_type'], 'shipment_verifications_shipment_type_idx');
        });

        Schema::table('customer_notifications', function (Blueprint $table): void {
            $table->index(['user_id', 'is_read', 'created_at'], 'customer_notifications_user_read_created_idx');
        });

        Schema::table('employees', function (Blueprint $table): void {
            $table->index('job_id', 'employees_job_id_idx');
        });

        Schema::table('customer_addresses', function (Blueprint $table): void {
            $table->index('city_id', 'customer_addresses_city_id_idx');
            $table->index('district_id', 'customer_addresses_district_id_idx');
        });

        Schema::table('password_reset_codes', function (Blueprint $table): void {
            $table->index('user_id', 'password_reset_codes_user_id_idx');
        });
    }

    public function down(): void
    {
        Schema::table('shipments', function (Blueprint $table): void {
            $table->dropIndex('shipments_customer_status_idx');
            $table->dropIndex('shipments_customer_created_idx');
            $table->dropIndex('shipments_sender_branch_status_idx');
            $table->dropIndex('shipments_receiver_branch_status_idx');
            $table->dropIndex('shipments_pickup_courier_idx');
            $table->dropIndex('shipments_delivery_courier_idx');
            $table->dropIndex('shipments_pickup_assigned_branch_idx');
            $table->dropIndex('shipments_pickup_district_idx');
            $table->dropIndex('shipments_pickup_city_idx');
            $table->dropIndex('shipments_created_by_employee_idx');
            $table->dropIndex('shipments_created_at_idx');
        });

        Schema::table('parcels', function (Blueprint $table): void {
            $table->dropIndex('parcels_shipment_id_idx');
            $table->dropIndex('parcels_parcel_type_id_idx');
        });

        Schema::table('shipment_schedules', function (Blueprint $table): void {
            $table->dropIndex('shipment_schedules_shipment_id_idx');
        });

        Schema::table('shipment_verifications', function (Blueprint $table): void {
            $table->dropIndex('shipment_verifications_shipment_type_idx');
        });

        Schema::table('customer_notifications', function (Blueprint $table): void {
            $table->dropIndex('customer_notifications_user_read_created_idx');
        });

        Schema::table('employees', function (Blueprint $table): void {
            $table->dropIndex('employees_job_id_idx');
        });

        Schema::table('customer_addresses', function (Blueprint $table): void {
            $table->dropIndex('customer_addresses_city_id_idx');
            $table->dropIndex('customer_addresses_district_id_idx');
        });

        Schema::table('password_reset_codes', function (Blueprint $table): void {
            $table->dropIndex('password_reset_codes_user_id_idx');
        });
    }
};
