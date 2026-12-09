<?php

namespace App\Features\Trips\Presentation\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StoreTripRequest extends FormRequest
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
            'source_branch_id' => ['required', 'integer', Rule::exists('branches', 'id')],
            'destination_branch_id' => ['required', 'integer', Rule::exists('branches', 'id'), 'different:source_branch_id'],
            'driver_user_id' => ['required', 'integer', Rule::exists('users', 'id')],
            'vehicle_id' => ['nullable', 'integer', Rule::exists('vehicles', 'id')],
            'notes' => ['nullable', 'string', 'max:1000'],
        ];
    }
}
