<?php

namespace App\Features\Locations\Presentation\Http\Requests;

use App\Features\Customers\Infrastructure\Persistence\Models\District;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class UpdateDistrictRequest extends FormRequest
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
        $districtId = $this->route('district');
        $cityId = $this->input('city_id') ?? District::query()->find($districtId)?->city_id;

        return [
            'city_id' => ['sometimes', 'integer', Rule::exists('cities', 'id')],
            'name_ar' => [
                'sometimes',
                'string',
                'max:255',
                Rule::unique('districts', 'name_ar')
                    ->where('city_id', $cityId)
                    ->ignore($districtId),
            ],
            'name_en' => ['sometimes', 'nullable', 'string', 'max:255'],
            'code' => [
                'sometimes',
                'nullable',
                'string',
                'max:32',
                'regex:/^[a-z0-9_]+$/',
                Rule::unique('districts', 'code')
                    ->where('city_id', $cityId)
                    ->ignore($districtId),
            ],
            'delivery_price' => ['sometimes', 'nullable', 'numeric', 'min:0'],
        ];
    }
}
