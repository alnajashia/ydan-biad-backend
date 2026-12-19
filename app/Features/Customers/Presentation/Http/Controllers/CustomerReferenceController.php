<?php

namespace App\Features\Customers\Presentation\Http\Controllers;

use App\Features\Customers\Domain\Enums\BranchStatus;
use App\Features\Customers\Infrastructure\Persistence\Models\Branch;
use App\Features\Customers\Infrastructure\Persistence\Models\City;
use App\Features\Customers\Infrastructure\Persistence\Models\ParcelTypeModel;
use App\Features\Customers\Infrastructure\Persistence\Models\ShippingPrice;
use App\Http\Controllers\Controller;
use Illuminate\Http\JsonResponse;
use Illuminate\Support\Facades\Cache;

class CustomerReferenceController extends Controller
{
    private const REFERENCE_TTL_SECONDS = 600;

    public function cities(): JsonResponse
    {
        $cities = Cache::remember('reference:cities:v2', self::REFERENCE_TTL_SECONDS, function () {
            return City::query()
                ->with(['districts' => fn ($q) => $q->orderBy('name_ar')])
                ->orderBy('name_ar')
                ->get()
                ->toArray();
        });

        return response()->json(['data' => $cities]);
    }

    public function branches(): JsonResponse
    {
        $branches = Cache::remember('reference:branches:v2', self::REFERENCE_TTL_SECONDS, function () {
            $items = Branch::query()
                ->with(['city', 'district'])
                ->where('status', BranchStatus::Active->value)
                ->orderBy('name')
                ->get();

            // delivery_price is resolved live (district, else city) —
            // there is no branch-level price column to go stale.
            $items->each(fn (Branch $branch) => $branch->setAttribute(
                'delivery_price',
                $branch->district?->delivery_price ?? $branch->city?->delivery_price,
            ));

            return $items->toArray();
        });

        return response()->json(['data' => $branches]);
    }

    public function prices(): JsonResponse
    {
        $prices = Cache::remember('reference:prices:v2', self::REFERENCE_TTL_SECONDS, function () {
            return ShippingPrice::query()
                ->with(['sourceCity', 'destinationCity'])
                ->orderBy('source_city_id')
                ->get()
                ->toArray();
        });

        return response()->json(['data' => $prices]);
    }

    public function parcelTypes(): JsonResponse
    {
        $types = Cache::remember('reference:parcel_types:v2', self::REFERENCE_TTL_SECONDS, function () {
            return ParcelTypeModel::query()->orderBy('id')->get()->toArray();
        });

        return response()->json(['data' => $types]);
    }
}
