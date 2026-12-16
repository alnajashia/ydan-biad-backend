<?php

namespace App\Features\Locations\Presentation\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class UpdateCityRequest extends FormRequest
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
        $cityId = $this->route('city');

        return [
            'name_ar' => [
                'sometimes',
                'string',
                'max:255',
                Rule::unique('cities', 'name_ar')->ignore($cityId),
            ],
            'name_en' => [
                'sometimes',
                'string',
                'max:255',
                Rule::unique('cities', 'name_en')->ignore($cityId),
            ],
            'code' => [
                'sometimes',
                'nullable',
                'string',
                'max:32',
                'regex:/^[a-z0-9_]+$/',
                Rule::unique('cities', 'code')->ignore($cityId),
            ],
            'delivery_price' => ['sometimes', 'nullable', 'numeric', 'min:0'],
        ];
    }
}
