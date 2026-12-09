<?php

namespace App\Features\Reports\Presentation\Http\Requests;

use App\Features\Customers\Domain\Enums\ShipmentStatus;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Rules\Enum;

class ShipmentsReportRequest extends FormRequest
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
        $toRules = ['nullable', 'date'];

        if ($this->filled('from')) {
            $toRules[] = 'after_or_equal:from';
        }

        return [
            'from' => ['nullable', 'date'],
            'to' => $toRules,
            'status' => ['nullable', new Enum(ShipmentStatus::class)],
            'branch_id' => ['nullable', 'integer', Rule::exists('branches', 'id')],
            'per_page' => ['nullable', 'integer', 'min:1', 'max:100'],
        ];
    }
}
