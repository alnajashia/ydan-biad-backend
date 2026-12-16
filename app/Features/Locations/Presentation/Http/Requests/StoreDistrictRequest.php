<?php

namespace App\Features\Locations\Presentation\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StoreDistrictRequest extends FormRequest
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
            'city_id' => ['required', 'integer', Rule::exists('cities', 'id')],
            'name_ar' => [
                'required',
                'string',
                'max:255',
                Rule::unique('districts', 'name_ar')->where('city_id', $this->input('city_id')),
            ],
            'name_en' => ['nullable', 'string', 'max:255'],
            'code' => [
                'nullable',
                'string',
                'max:32',
                'regex:/^[a-z0-9_]+$/',
                Rule::unique('districts', 'code')->where('city_id', $this->input('city_id')),
            ],
            'delivery_price' => ['nullable', 'numeric', 'min:0'],
        ];
    }
}
