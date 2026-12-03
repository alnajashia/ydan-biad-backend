<?php

namespace App\Features\Employees\Presentation\Http\Requests;

use App\Features\Employees\Domain\Enums\EmployeeJobTitle;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Rules\Enum;

class UpdateEmployeeRequest extends FormRequest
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
        $employeeId = $this->route('employee');

        return [
            'branch_id' => ['sometimes', 'integer', Rule::exists('branches', 'id')],
            'job_title' => ['sometimes', new Enum(EmployeeJobTitle::class)],
            'employee_number' => [
                'sometimes',
                'nullable',
                'string',
                'max:50',
                Rule::unique('employees', 'employee_number')->ignore($employeeId),
            ],
        ];
    }
}
