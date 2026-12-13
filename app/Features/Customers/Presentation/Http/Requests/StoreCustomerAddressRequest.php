<?php

namespace App\Features\Customers\Presentation\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StoreCustomerAddressRequest extends FormRequest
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
            'label' => ['nullable', 'string', 'max:100'],
            'city_id' => ['required', 'integer', Rule::exists('cities', 'id')],
            'district_id' => [
                'nullable',
                'integer',
                Rule::exists('districts', 'id')->where(
                    fn ($query) => $query->where('city_id', $this->input('city_id')),
                ),
            ],
            'address_line' => ['required', 'string', 'max:1000'],
            'latitude' => ['nullable', 'numeric', 'between:-90,90'],
            'longitude' => ['nullable', 'numeric', 'between:-180,180'],
            'is_default' => ['sometimes', 'boolean'],
        ];
    }
}
