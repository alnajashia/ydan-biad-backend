<?php

namespace App\Features\Locations\Presentation\Http\Controllers;

use App\Features\Locations\Application\UseCases\ListWorkingDaysUseCase;
use App\Features\Locations\Application\UseCases\UpsertWorkingDayUseCase;
use App\Features\Locations\Presentation\Http\Requests\StoreWorkingDayRequest;
use App\Http\Controllers\Controller;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class WorkingDayController extends Controller
{
    public function __construct(
        private readonly ListWorkingDaysUseCase $listWorkingDays,
        private readonly UpsertWorkingDayUseCase $upsertWorkingDay,
    ) {}

    public function index(Request $request): JsonResponse
    {
        return response()->json([
            'working_days' => $this->listWorkingDays->execute(
                $request->user(),
                $request->integer('branch_id') ?: null,
            ),
        ]);
    }

    public function store(StoreWorkingDayRequest $request): JsonResponse
    {
        $workingDay = $this->upsertWorkingDay->execute(
            $request->user(),
            $request->validated('branch_id'),
            $request->validated('weekday'),
            $request->validated('is_open'),
            $request->validated('open_time'),
            $request->validated('close_time'),
        );

        return response()->json(['working_day' => [
            'branch_id' => $workingDay->branch_id,
            'weekday' => $workingDay->weekday,
            'is_open' => $workingDay->is_open,
            'open_time' => $workingDay->open_time,
            'close_time' => $workingDay->close_time,
        ]]);
    }
}
