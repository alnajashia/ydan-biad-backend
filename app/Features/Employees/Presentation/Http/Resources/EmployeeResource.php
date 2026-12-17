<?php

namespace App\Features\Employees\Presentation\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class EmployeeResource extends JsonResource
{
    /**
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'user_id' => $this->userId,
            'branch_id' => $this->branchId,
            'job_id' => $this->jobId,
            'job' => $this->job !== null ? new JobResource($this->job) : null,
            'user' => $this->user,
            'branch' => $this->branch,
            'employee_number' => $this->employeeNumber,
            'created_at' => $this->createdAt?->format(DATE_ATOM),
            'updated_at' => $this->updatedAt?->format(DATE_ATOM),
        ];
    }
}
