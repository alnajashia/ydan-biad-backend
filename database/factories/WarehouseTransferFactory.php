<?php

namespace Database\Factories;

use App\Features\Customers\Infrastructure\Persistence\Models\Customer;
use App\Features\Customers\Infrastructure\Persistence\Models\Shipment;
use App\Features\Customers\Infrastructure\Persistence\Models\WarehouseTransfer;
use App\Features\Employees\Infrastructure\Persistence\Models\Employee;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Str;

/**
 * @extends Factory<WarehouseTransfer>
 */
class WarehouseTransferFactory extends Factory
{
    protected $model = WarehouseTransfer::class;

    /**
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'shipment_id' => fn (): int => Shipment::query()->create([
                'tracking_number' => 'YB-'.strtoupper(Str::random(6)),
                'customer_id' => Customer::factory()->create()->id,
                'status' => 'at_source_branch',
                'recipient_name' => 'مستلم تجريبي',
                'recipient_phone' => '777000111',
                'total_weight' => 2.0,
                'total_price' => 1500,
            ])->id,
            'initiated_by_employee_id' => Employee::factory(),
            'confirmed_by_keeper_id' => null,
            'status' => 'pending',
        ];
    }
}
