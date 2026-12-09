<?php

namespace App\Features\Audit\Presentation\Http\Controllers;

use App\Features\Audit\Application\UseCases\ListActivityLogsUseCase;
use App\Features\Audit\Presentation\Http\Resources\ActivityLogResource;
use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;

class ActivityLogController extends Controller
{
    public function __construct(
        private readonly ListActivityLogsUseCase $listLogs,
    ) {}

    public function index(Request $request): AnonymousResourceCollection
    {
        $validated = $request->validate([
            'user_id' => ['nullable', 'integer'],
            'action' => ['nullable', 'string', 'max:128'],
            'table_name' => ['nullable', 'string', 'max:64'],
            'auditable_type' => ['nullable', 'string', 'max:255'],
            'auditable_id' => ['nullable', 'integer'],
            'from' => ['nullable', 'date'],
            'to' => ['nullable', 'date', 'after_or_equal:from'],
            'per_page' => ['nullable', 'integer', 'min:1', 'max:100'],
        ]);

        $logs = $this->listLogs->execute(
            $validated,
            (int) ($validated['per_page'] ?? 20),
        );

        return ActivityLogResource::collection($logs);
    }
}
