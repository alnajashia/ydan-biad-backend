<?php

namespace App\Features\Locations\Presentation\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class StoreWorkingDayRequest extends FormRequest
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
            'branch_id' => ['nullable', 'integer', 'exists:branches,id'],
            'weekday' => ['required', 'integer', 'between:0,6'],
            'is_open' => ['required', 'boolean'],
            'open_time' => ['nullable', 'date_format:H:i', 'required_if:is_open,true'],
            'close_time' => ['nullable', 'date_format:H:i', 'required_if:is_open,true', 'after:open_time'],
        ];
    }
}
