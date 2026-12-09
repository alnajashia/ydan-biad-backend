<?php

namespace App\Features\Employees\Infrastructure\Persistence\Repositories;

use App\Features\Employees\Domain\Entities\JobEntity;
use App\Features\Employees\Domain\Repositories\JobRepositoryInterface;
use App\Features\Employees\Infrastructure\Persistence\Mappers\JobMapper;
use App\Features\Employees\Infrastructure\Persistence\Models\Employee;
use App\Features\Employees\Infrastructure\Persistence\Models\Job;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;

class EloquentJobRepository implements JobRepositoryInterface
{
    /**
     * @param  array<string, mixed>  $data
     */
    public function create(array $data): JobEntity
    {
        $model = Job::create($data);

        return JobMapper::toEntity($model);
    }

    /**
     * @param  array<string, mixed>  $data
     */
    public function update(int $jobId, array $data): JobEntity
    {
        $model = Job::query()->findOrFail($jobId);
        $model->update($data);
        $model->refresh();

        return JobMapper::toEntity($model);
    }

    public function delete(int $jobId): bool
    {
        $model = Job::query()->find($jobId);

        if ($model === null) {
            return false;
        }

        return (bool) $model->delete();
    }

    public function findById(int $id): ?JobEntity
    {
        $model = Job::query()->find($id);

        return $model !== null ? JobMapper::toEntity($model) : null;
    }

    /**
     * @return LengthAwarePaginator<int, JobEntity>
     */
    public function paginate(int $perPage = 15): LengthAwarePaginator
    {
        $paginator = Job::query()->latest()->paginate($perPage);

        $paginator->setCollection(
            $paginator->getCollection()->map(
                fn (Job $model): JobEntity => JobMapper::toEntity($model),
            ),
        );

        return $paginator;
    }

    public function countEmployees(int $jobId): int
    {
        return Employee::query()->where('job_id', $jobId)->count();
    }
}
