<?php

namespace App\Features\Locations\Presentation\Http\Controllers;

use App\Features\Locations\Application\UseCases\AvailableDatesUseCase;
use App\Http\Controllers\Controller;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class AvailableDatesController extends Controller
{
    public function __construct(
        private readonly AvailableDatesUseCase $availableDates,
    ) {}

    public function show(Request $request, int $branch): JsonResponse
    {
        $days = min(max($request->integer('days', 14), 1), 60);

        return response()->json([
            'branch_id' => $branch,
            'dates' => $this->availableDates->execute($branch, $days),
        ]);
    }
}
