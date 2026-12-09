<?php

namespace App\Features\Audit\Application\UseCases;

use App\Features\Audit\Infrastructure\Persistence\Models\ActivityLog;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;

class ListActivityLogsUseCase
{
    /**
     * @param  array<string, mixed>  $filters
     */
    public function execute(array $filters, int $perPage = 20): LengthAwarePaginator
    {
        $query = ActivityLog::query()->with('user')->latest('id');

        if (! empty($filters['user_id'])) {
            $query->where('user_id', (int) $filters['user_id']);
        }

        if (! empty($filters['action'])) {
            $query->where('action', $filters['action']);
        }

        if (! empty($filters['table_name'])) {
            $query->where('table_name', $filters['table_name']);
        }

        if (! empty($filters['auditable_type'])) {
            $query->where('auditable_type', $filters['auditable_type']);
        }

        if (! empty($filters['auditable_id'])) {
            $query->where('auditable_id', (int) $filters['auditable_id']);
        }

        if (! empty($filters['from'])) {
            $query->whereDate('created_at', '>=', $filters['from']);
        }

        if (! empty($filters['to'])) {
            $query->whereDate('created_at', '<=', $filters['to']);
        }

        return $query->paginate($perPage);
    }
}
