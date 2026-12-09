<?php

namespace App\Features\Reports\Presentation\Http\Controllers;

use App\Features\Reports\Application\Services\ReportService;
use App\Features\Reports\Presentation\Http\Resources\DashboardSummaryResource;
use App\Http\Controllers\Controller;
use Illuminate\Http\JsonResponse;

class AdminDashboardController extends Controller
{
    public function __construct(
        private readonly ReportService $reports,
    ) {}

    public function __invoke(): JsonResponse
    {
        return response()->json([
            'dashboard' => new DashboardSummaryResource($this->reports->dashboard()),
        ]);
    }
}
