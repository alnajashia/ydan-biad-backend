<?php

namespace App\Features\Trips\Presentation\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class UpdateTripRequest extends FormRequest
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
            'source_branch_id' => ['sometimes', 'integer', Rule::exists('branches', 'id')],
            'destination_branch_id' => ['sometimes', 'integer', Rule::exists('branches', 'id')],
            'driver_user_id' => ['sometimes', 'integer', Rule::exists('users', 'id')],
            'vehicle_id' => ['sometimes', 'nullable', 'integer', Rule::exists('vehicles', 'id')],
            'notes' => ['sometimes', 'nullable', 'string', 'max:1000'],
        ];
    }
}
