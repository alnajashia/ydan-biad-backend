<?php

namespace App\Features\Fleet\Presentation\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StoreVehicleTypeRequest extends FormRequest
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
            'name_ar' => ['required', 'string', 'max:100', Rule::unique('vehicle_types', 'name_ar')],
            'name_en' => ['nullable', 'string', 'max:100'],
        ];
    }
}
