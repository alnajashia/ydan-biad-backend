<?php

namespace App\Features\Locations\Presentation\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StoreCityRequest extends FormRequest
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
            'name_ar' => ['required', 'string', 'max:255', Rule::unique('cities', 'name_ar')],
            'name_en' => ['required', 'string', 'max:255', Rule::unique('cities', 'name_en')],
            'code' => ['nullable', 'string', 'max:32', 'regex:/^[a-z0-9_]+$/', Rule::unique('cities', 'code')],
            'delivery_price' => ['nullable', 'numeric', 'min:0'],
        ];
    }
}
