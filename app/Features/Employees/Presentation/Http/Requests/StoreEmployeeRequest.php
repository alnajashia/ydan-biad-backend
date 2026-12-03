<?php

namespace App\Features\Employees\Presentation\Http\Requests;

use App\Features\Employees\Domain\Enums\EmployeeJobTitle;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Rules\Enum;

class StoreEmployeeRequest extends FormRequest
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
            'user_id' => [
                'required',
                'integer',
                Rule::exists('users', 'id'),
                Rule::unique('employees', 'user_id'),
            ],
            'branch_id' => ['required', 'integer', Rule::exists('branches', 'id')],
            'job_title' => ['required', new Enum(EmployeeJobTitle::class)],
            'employee_number' => ['nullable', 'string', 'max:50', Rule::unique('employees', 'employee_number')],
        ];
    }
}
