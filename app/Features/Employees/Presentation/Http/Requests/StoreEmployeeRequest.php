<?php

namespace App\Features\Employees\Presentation\Http\Requests;

use App\Features\Users\Domain\Enums\UserRole;
use App\Features\Users\Infrastructure\Persistence\Models\User;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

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
        $user = User::query()->find($this->input('user_id'));
        $isBranchManager = $user !== null && $user->role === UserRole::BranchManager;

        return [
            'user_id' => [
                'required',
                'integer',
                Rule::exists('users', 'id'),
                Rule::unique('employees', 'user_id'),
            ],
            // A branch manager gets his branch from the branch form,
            // so his profile is created without one; every other
            // employee must belong to a branch from the start.
            'branch_id' => [
                Rule::requiredIf(! $isBranchManager),
                'nullable',
                'integer',
                Rule::exists('branches', 'id'),
            ],
            'job_id' => ['required', 'integer', Rule::exists('jobs', 'id')],
            'employee_number' => ['nullable', 'string', 'max:50', Rule::unique('employees', 'employee_number')],
        ];
    }
}
