<?php

namespace App\Features\Employees\Presentation\Http\Requests;

use Illuminate\Validation\Rule;

/**
 * Admin one-step employee creation (Ahmed, 2026-12-17): the system
 * admin either picks an existing account or enters the person's data
 * in the same form; this request covers the second mode — account +
 * employee profile together, branch chosen explicitly, any job
 * (including «مدير فرع») allowed. Role is derived from the job.
 */
class StoreAdminEmployeeWithAccountRequest extends StoreBranchEmployeeRequest
{
    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return array_merge(parent::rules(), [
            'branch_id' => ['required', 'integer', Rule::exists('branches', 'id')],
        ]);
    }
}
