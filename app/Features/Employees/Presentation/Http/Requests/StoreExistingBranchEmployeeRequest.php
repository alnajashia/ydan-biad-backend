<?php

namespace App\Features\Employees\Presentation\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

/**
 * Branch manager assigns an EXISTING user account as an employee of
 * his own branch (Ahmed, 2026-12-17) — the alternative to entering a
 * new person's data in the same form. The «مدير فرع» job is refused
 * in the controller; only the system admin appoints managers.
 */
class StoreExistingBranchEmployeeRequest extends FormRequest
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
            'user_id' => ['required', 'integer', Rule::exists('users', 'id'), Rule::unique('employees', 'user_id')],
            'job_id' => ['required', 'integer', Rule::exists('jobs', 'id')],
            'employee_number' => ['nullable', 'string', 'max:50', Rule::unique('employees', 'employee_number')],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'user_id.unique' => 'هذا الحساب مرتبط بملف موظف مسبقاً.',
            'user_id.required' => 'اختر حساب المستخدم.',
            'job_id.required' => 'اختر وظيفة الموظف.',
        ];
    }
}
