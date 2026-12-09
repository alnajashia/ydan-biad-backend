<?php

namespace App\Features\Locations\Presentation\Http\Controllers;

use App\Features\Locations\Application\UseCases\CreateHolidayUseCase;
use App\Features\Locations\Application\UseCases\DeleteHolidayUseCase;
use App\Features\Locations\Application\UseCases\ListHolidaysUseCase;
use App\Features\Locations\Presentation\Http\Requests\StoreHolidayRequest;
use App\Features\Locations\Presentation\Http\Resources\HolidayResource;
use App\Http\Controllers\Controller;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;

class HolidayController extends Controller
{
    public function __construct(
        private readonly ListHolidaysUseCase $listHolidays,
        private readonly CreateHolidayUseCase $createHoliday,
        private readonly DeleteHolidayUseCase $deleteHoliday,
    ) {}

    public function index(Request $request): AnonymousResourceCollection
    {
        $perPage = min(max($request->integer('per_page', 15), 1), 100);

        return HolidayResource::collection($this->listHolidays->execute(
            $request->user(),
            $request->integer('branch_id') ?: null,
            $perPage,
        ));
    }

    public function store(StoreHolidayRequest $request): JsonResponse
    {
        $holiday = $this->createHoliday->execute(
            $request->user(),
            $request->validated('branch_id'),
            $request->validated('date'),
            $request->validated('name'),
        );

        return response()->json(['holiday' => new HolidayResource($holiday)], 201);
    }

    public function destroy(Request $request, int $holiday): JsonResponse
    {
        $this->deleteHoliday->execute($request->user(), $holiday);

        return response()->json(['message' => 'Holiday deleted.']);
    }
}
