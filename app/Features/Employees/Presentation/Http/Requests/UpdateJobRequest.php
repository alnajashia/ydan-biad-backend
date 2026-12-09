<?php

namespace App\Features\Employees\Presentation\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class UpdateJobRequest extends FormRequest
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
        $jobId = $this->route('job');

        return [
            'name' => [
                'sometimes',
                'string',
                'max:255',
                Rule::unique('jobs', 'name')->ignore($jobId),
            ],
        ];
    }
}
