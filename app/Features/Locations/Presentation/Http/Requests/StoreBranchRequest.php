<?php

namespace App\Features\Locations\Presentation\Http\Requests;

use App\Features\Customers\Domain\Enums\BranchStatus;
use App\Features\Customers\Domain\Enums\ShipmentVisibility;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Rules\Enum;

class StoreBranchRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            'name' => ['required', 'string', 'max:255', Rule::unique('branches', 'name')],
            'status' => ['nullable', new Enum(BranchStatus::class)],
            'address_details' => ['nullable', 'string', 'max:1000'],
            'latitude' => ['nullable', 'numeric', 'between:-90,90'],
            'longitude' => ['nullable', 'numeric', 'between:-180,180'],
            'city_id' => ['required', 'integer', Rule::exists('cities', 'id')],
            'district_id' => [
                'nullable',
                'integer',
                Rule::exists('districts', 'id')->where('city_id', $this->input('city_id')),
            ],
            'shipment_visibility' => ['nullable', new Enum(ShipmentVisibility::class)],
            'manager_employee_id' => ['nullable', 'integer', Rule::exists('employees', 'id')],
        ];
    }
}
