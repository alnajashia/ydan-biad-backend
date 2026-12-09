<?php

namespace App\Features\Employees\Infrastructure\Persistence\Mappers;

use App\Features\Employees\Domain\Entities\JobEntity;
use App\Features\Employees\Infrastructure\Persistence\Models\Job;

final class JobMapper
{
    public static function toEntity(Job $job): JobEntity
    {
        return new JobEntity(
            id: $job->id,
            name: $job->name,
            createdAt: $job->created_at?->toDateTimeImmutable(),
            updatedAt: $job->updated_at?->toDateTimeImmutable(),
        );
    }
}
