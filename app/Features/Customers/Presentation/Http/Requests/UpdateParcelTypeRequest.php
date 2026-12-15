<?php

namespace App\Features\Customers\Presentation\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class UpdateParcelTypeRequest extends FormRequest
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
        $parcelTypeId = (int) $this->route('parcelType');

        return [
            'name_ar' => ['sometimes', 'required', 'string', 'max:100', Rule::unique('parcel_types', 'name_ar')->ignore($parcelTypeId)],
            'name_en' => ['sometimes', 'nullable', 'string', 'max:100'],
            'code' => ['sometimes', 'nullable', 'string', 'max:64', 'regex:/^[a-z0-9_]+$/', Rule::unique('parcel_types', 'code')->ignore($parcelTypeId)],
        ];
    }
}
