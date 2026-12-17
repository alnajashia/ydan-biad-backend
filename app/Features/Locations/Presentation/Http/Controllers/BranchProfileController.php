<?php

namespace App\Features\Locations\Presentation\Http\Controllers;

use App\Features\Customers\Infrastructure\Persistence\Models\Branch;
use App\Features\Employees\Infrastructure\Persistence\Models\Employee;
use App\Features\Locations\Infrastructure\Persistence\Support\BranchManagerSynchronizer;
use App\Http\Controllers\Controller;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

/**
 * Own-branch profile for branch staff (branch manager / employee /
 * warehouse keeper). ONE source of truth per field, read live:
 *
 * - delivery_price: the branch district's delivery_price, falling
 *   back to its city's — the same resolution pricing uses. There is
 *   no branch-level price column to go stale.
 * - manager: the employee record holding job «مدير فرع» at this
 *   branch. branches.manager_employee_id is only a synced cache and
 *   is never read here.
 */
class BranchProfileController extends Controller
{
    public function show(Request $request): JsonResponse
    {
        $employee = Employee::query()
            ->where('user_id', $request->user()->id)
            ->first();

        if ($employee === null || $employee->branch_id === null) {
            abort(404);
        }

        $branch = Branch::query()
            ->with(['city', 'district'])
            ->find($employee->branch_id);

        if ($branch === null) {
            abort(404);
        }

        $districtPrice = $branch->district?->delivery_price;
        $cityPrice = $branch->city?->delivery_price;
        $deliveryPrice = $districtPrice ?? $cityPrice;

        $managerId = BranchManagerSynchronizer::managerEmployeeIdForBranch($branch->id);
        $manager = $managerId !== null
            ? Employee::query()->with('user')->find($managerId)
            : null;

        return response()->json([
            'branch' => [
                'id' => $branch->id,
                'name' => $branch->name,
                'status' => $branch->status->value,
                'address_details' => $branch->address_details,
                'latitude' => $branch->latitude,
                'longitude' => $branch->longitude,
                'city_id' => $branch->city_id,
                'district_id' => $branch->district_id,
                'city_name' => $branch->city?->name_ar,
                'district_name' => $branch->district?->name_ar,
                'delivery_price' => $deliveryPrice !== null ? (float) $deliveryPrice : null,
                'delivery_price_source' => $districtPrice !== null
                    ? 'district'
                    : ($cityPrice !== null ? 'city' : null),
                'manager' => $manager !== null ? [
                    'employee_id' => $manager->id,
                    'full_name' => $manager->user?->full_name,
                    'phone' => $manager->user?->phone,
                ] : null,
            ],
        ]);
    }
}
