<?php

namespace App\Features\Customers\Presentation\Http\Controllers;

use App\Features\Customers\Domain\Enums\BranchStatus;
use App\Features\Customers\Infrastructure\Persistence\Models\Branch;
use App\Features\Customers\Infrastructure\Persistence\Models\City;
use App\Features\Customers\Infrastructure\Persistence\Models\ParcelTypeModel;
use App\Features\Customers\Infrastructure\Persistence\Models\ShippingPrice;
use App\Http\Controllers\Controller;
use Illuminate\Http\JsonResponse;

class CustomerReferenceController extends Controller
{
    public function cities(): JsonResponse
    {
        $cities = City::query()
            ->with(['districts' => fn ($q) => $q->orderBy('name_ar')])
            ->orderBy('name_ar')
            ->get();

        return response()->json(['data' => $cities]);
    }

    public function branches(): JsonResponse
    {
        $branches = Branch::query()
            ->with(['city', 'district'])
            ->where('status', BranchStatus::Active->value)
            ->orderBy('name')
            ->get();

        // delivery_price is resolved live (district, else city) —
        // there is no branch-level price column to go stale.
        $branches->each(fn (Branch $branch) => $branch->setAttribute(
            'delivery_price',
            $branch->district?->delivery_price ?? $branch->city?->delivery_price,
        ));

        return response()->json(['data' => $branches]);
    }

    public function prices(): JsonResponse
    {
        $prices = ShippingPrice::query()
            ->with(['sourceCity', 'destinationCity'])
            ->orderBy('source_city_id')
            ->get();

        return response()->json(['data' => $prices]);
    }

    public function parcelTypes(): JsonResponse
    {
        $types = ParcelTypeModel::query()->orderBy('id')->get();

        return response()->json(['data' => $types]);
    }
}
