<?php

namespace App\Features\Reports\Infrastructure\Providers;

use App\Features\Reports\Domain\Repositories\ReportRepositoryInterface;
use App\Features\Reports\Infrastructure\Persistence\Repositories\EloquentReportRepository;
use Illuminate\Support\ServiceProvider;

class ReportsServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        $this->app->bind(ReportRepositoryInterface::class, EloquentReportRepository::class);
    }

    public function boot(): void
    {
        //
    }
}
