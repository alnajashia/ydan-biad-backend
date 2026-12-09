<?php

namespace App\Features\Locations\Presentation\Http\Requests;

use App\Features\Customers\Domain\Enums\BranchStatus;
use App\Features\Customers\Infrastructure\Persistence\Models\Branch;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Rules\Enum;

class UpdateBranchRequest extends FormRequest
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
        $branchId = $this->route('branch');
        $cityId = $this->input('city_id') ?? Branch::query()->find($branchId)?->city_id;

        return [
            'name' => [
                'sometimes',
                'string',
                'max:255',
                Rule::unique('branches', 'name')->ignore($branchId),
            ],
            'status' => ['sometimes', 'nullable', new Enum(BranchStatus::class)],
            'delivery_price' => ['sometimes', 'nullable', 'numeric', 'min:0'],
            'address_details' => ['sometimes', 'nullable', 'string', 'max:1000'],
            'latitude' => ['sometimes', 'nullable', 'numeric', 'between:-90,90'],
            'longitude' => ['sometimes', 'nullable', 'numeric', 'between:-180,180'],
            'city_id' => ['sometimes', 'integer', Rule::exists('cities', 'id')],
            'district_id' => [
                'sometimes',
                'nullable',
                'integer',
                Rule::exists('districts', 'id')->where('city_id', $cityId),
            ],
            'manager_employee_id' => ['sometimes', 'nullable', 'integer', Rule::exists('employees', 'id')],
        ];
    }
}
