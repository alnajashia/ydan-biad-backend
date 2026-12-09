<?php

namespace App\Features\Customers\Presentation\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class StoreParcelTypeRequestRequest extends FormRequest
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
            'requested_name' => ['required', 'string', 'max:100'],
            'description' => ['nullable', 'string', 'max:1000'],
        ];
    }
}
