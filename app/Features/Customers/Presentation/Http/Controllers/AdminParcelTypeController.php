<?php

namespace App\Features\Customers\Presentation\Http\Controllers;

use App\Features\Customers\Infrastructure\Persistence\Models\Parcel;
use App\Features\Customers\Infrastructure\Persistence\Models\ParcelTypeModel;
use App\Features\Customers\Presentation\Http\Requests\StoreParcelTypeRequest;
use App\Features\Customers\Presentation\Http\Requests\UpdateParcelTypeRequest;
use App\Features\Customers\Presentation\Http\Resources\ParcelTypeResource;
use App\Http\Controllers\Controller;
use Illuminate\Http\JsonResponse;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

/**
 * The parcel-type catalog (مستندات / طرد / إلكترونيات … + whatever
 * the admin adds), managed from the «أنواع الطرود» admin page next
 * to customer requests. Admin-only via the route group.
 */
class AdminParcelTypeController extends Controller
{
    public function index(): JsonResponse
    {
        return response()->json([
            'data' => ParcelTypeResource::collection(
                ParcelTypeModel::query()->orderBy('id')->get(),
            ),
        ]);
    }

    public function store(StoreParcelTypeRequest $request): JsonResponse
    {
        $validated = $request->validated();
        $code = $validated['code'] ?? null;

        if ($code === null || $code === '') {
            $nameEn = $validated['name_en'] ?? null;
            $code = $nameEn !== null && $nameEn !== ''
                ? Str::slug($nameEn, '_')
                : 'custom_'.Str::lower(Str::random(8));

            if (ParcelTypeModel::query()->where('code', $code)->exists()) {
                $code .= '_'.Str::lower(Str::random(4));
            }
        }

        $type = ParcelTypeModel::query()->create([
            'code' => $code,
            'name_ar' => $validated['name_ar'],
            'name_en' => $validated['name_en'] ?? null,
        ]);

        return response()->json([
            'message' => 'Parcel type created successfully.',
            'parcel_type' => new ParcelTypeResource($type),
        ], 201);
    }

    public function update(UpdateParcelTypeRequest $request, int $parcelType): JsonResponse
    {
        $type = ParcelTypeModel::query()->find($parcelType);

        if ($type === null) {
            abort(404);
        }

        $validated = $request->validated();

        // An empty code means "keep the current one" — codes are the
        // stable key shipments and the app tiles refer to.
        if (array_key_exists('code', $validated) && ($validated['code'] === null || $validated['code'] === '')) {
            unset($validated['code']);
        }

        $type->update($validated);

        return response()->json([
            'message' => 'Parcel type updated successfully.',
            'parcel_type' => new ParcelTypeResource($type->refresh()),
        ]);
    }

    public function destroy(int $parcelType): JsonResponse
    {
        $type = ParcelTypeModel::query()->find($parcelType);

        if ($type === null) {
            abort(404);
        }

        if (Parcel::query()->where('parcel_type_id', $type->id)->exists()
            || Parcel::query()->where('type_code', $type->code)->exists()) {
            throw ValidationException::withMessages([
                'parcel_type' => ['هذا النوع مستخدم في شحنات موجودة ولا يمكن حذفه.'],
            ]);
        }

        $type->delete();

        return response()->json(['message' => 'Parcel type deleted successfully.']);
    }
}
