<?php

namespace App\Features\Reports\Presentation\Http\Controllers;

use App\Features\Customers\Presentation\Http\Resources\ShipmentResource;
use App\Features\Reports\Application\DTOs\RevenueReportFilterDTO;
use App\Features\Reports\Application\DTOs\ShipmentReportFilterDTO;
use App\Features\Reports\Application\Services\ReportService;
use App\Features\Reports\Presentation\Http\Requests\RevenueReportRequest;
use App\Features\Reports\Presentation\Http\Requests\ShipmentsReportRequest;
use App\Features\Reports\Presentation\Http\Resources\BranchPerformanceResource;
use App\Features\Reports\Presentation\Http\Resources\RevenuePointResource;
use App\Http\Controllers\Controller;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;

class AdminReportController extends Controller
{
    public function __construct(
        private readonly ReportService $reports,
    ) {}

    public function branches(): AnonymousResourceCollection
    {
        return BranchPerformanceResource::collection($this->reports->branchPerformance());
    }

    public function shipments(ShipmentsReportRequest $request): JsonResponse
    {
        $result = $this->reports->shipmentsReport(
            ShipmentReportFilterDTO::toDto($request->validated()),
        );

        $paginator = $result['shipments'];

        return response()->json([
            'data' => ShipmentResource::collection($paginator->items()),
            'summary' => $result['summary'],
            'meta' => [
                'current_page' => $paginator->currentPage(),
                'last_page' => $paginator->lastPage(),
                'per_page' => $paginator->perPage(),
                'total' => $paginator->total(),
            ],
        ]);
    }

    public function revenue(RevenueReportRequest $request): JsonResponse
    {
        $filter = RevenueReportFilterDTO::toDto($request->validated());

        return response()->json([
            'data' => RevenuePointResource::collection($this->reports->revenueReport($filter)),
            'group_by' => $filter->groupBy->value,
            'from' => $filter->from->format('Y-m-d'),
            'to' => $filter->to->format('Y-m-d'),
        ]);
    }
}
