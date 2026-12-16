<?php

use App\Features\Audit\Presentation\Http\Controllers\ActivityLogController;
use App\Features\Customers\Presentation\Http\Controllers\AdminParcelTypeController;
use App\Features\Customers\Presentation\Http\Controllers\AdminParcelTypeRequestController;
use App\Features\Customers\Presentation\Http\Controllers\AdminShipmentController;
use App\Features\Customers\Presentation\Http\Controllers\BranchPickupTrackingController;
use App\Features\Customers\Presentation\Http\Controllers\CourierTaskController;
use App\Features\Customers\Presentation\Http\Controllers\CustomerAddressController;
use App\Features\Customers\Presentation\Http\Controllers\CustomerController;
use App\Features\Customers\Presentation\Http\Controllers\CustomerDashboardController;
use App\Features\Customers\Presentation\Http\Controllers\CustomerHomeDeliveryController;
use App\Features\Customers\Presentation\Http\Controllers\CustomerNotificationController;
use App\Features\Customers\Presentation\Http\Controllers\CustomerOtpController;
use App\Features\Customers\Presentation\Http\Controllers\CustomerParcelTypeRequestController;
use App\Features\Customers\Presentation\Http\Controllers\CustomerProfileController;
use App\Features\Customers\Presentation\Http\Controllers\CustomerReferenceController;
use App\Features\Customers\Presentation\Http\Controllers\CustomerShipmentController;
use App\Features\Customers\Presentation\Http\Controllers\EmployeeShipmentController;
use App\Features\Customers\Presentation\Http\Controllers\NotificationController;
use App\Features\Customers\Presentation\Http\Controllers\PickupQueueController;
use App\Features\Customers\Presentation\Http\Controllers\RecipientController;
use App\Features\Customers\Presentation\Http\Controllers\ShipmentCourierAssignmentController;
use App\Features\Customers\Presentation\Http\Controllers\ShipmentCustodyController;
use App\Features\Customers\Presentation\Http\Controllers\WarehouseTransferController;
use App\Features\Employees\Presentation\Http\Controllers\EmployeeController;
use App\Features\Employees\Presentation\Http\Controllers\EmployeeProfileController;
use App\Features\Employees\Presentation\Http\Controllers\JobController;
use App\Features\Fleet\Presentation\Http\Controllers\DriverController;
use App\Features\Fleet\Presentation\Http\Controllers\DriverVehicleController;
use App\Features\Fleet\Presentation\Http\Controllers\VehicleController;
use App\Features\Fleet\Presentation\Http\Controllers\VehicleTypeController;
use App\Features\Locations\Presentation\Http\Controllers\AvailableDatesController;
use App\Features\Locations\Presentation\Http\Controllers\BranchController;
use App\Features\Locations\Presentation\Http\Controllers\CityController;
use App\Features\Locations\Presentation\Http\Controllers\DistrictController;
use App\Features\Locations\Presentation\Http\Controllers\HolidayController;
use App\Features\Locations\Presentation\Http\Controllers\ShippingPriceController;
use App\Features\Locations\Presentation\Http\Controllers\WorkingDayController;
use App\Features\Reports\Presentation\Http\Controllers\AdminDashboardController;
use App\Features\Reports\Presentation\Http\Controllers\AdminReportController;
use App\Features\Trips\Presentation\Http\Controllers\DriverTripController;
use App\Features\Trips\Presentation\Http\Controllers\KeeperTripController;
use App\Features\Trips\Presentation\Http\Controllers\TripController;
use App\Features\Users\Infrastructure\Persistence\Mappers\UserMapper;
use App\Features\Users\Presentation\Http\Controllers\AuthController;
use App\Features\Users\Presentation\Http\Controllers\PhoneVerificationController;
use App\Features\Users\Presentation\Http\Controllers\UserController;
use App\Features\Users\Presentation\Http\Resources\UserResource;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;

// Public auth endpoints (Sanctum + rotating refresh tokens)
Route::post('/register', [AuthController::class, 'register'])->middleware('throttle:10,1');
Route::post('/login', [AuthController::class, 'login'])->middleware('throttle:5,1');
Route::post('/auth/refresh', [AuthController::class, 'refresh'])->middleware('throttle:5,1');

// Pre-registration phone verification: request a code, verify it, then
// register with the returned token. Codes are stored only — nothing here
// sends an SMS.
Route::post('/auth/phone/send-code', [PhoneVerificationController::class, 'sendCode'])->middleware('throttle:5,1');
Route::post('/auth/phone/verify', [PhoneVerificationController::class, 'verifyCode'])->middleware('throttle:10,1');

// Public reference data for registration & guest browsing (cities, branches, prices, parcel types)
Route::prefix('customer/reference')->group(function () {
    Route::get('/cities', [CustomerReferenceController::class, 'cities']);
    Route::get('/branches', [CustomerReferenceController::class, 'branches']);
    Route::get('/prices', [CustomerReferenceController::class, 'prices']);
    Route::get('/parcel-types', [CustomerReferenceController::class, 'parcelTypes']);
});

Route::middleware('auth:sanctum')->group(function () {
    Route::post('/logout', [AuthController::class, 'logout']);
    Route::post('/logout-all', [AuthController::class, 'logoutEverywhere']);

    Route::middleware('account.active')->group(function () {
        Route::get('/user', function (Request $request) {
            return new UserResource(UserMapper::toEntity($request->user()->load('customer')));
        });
        Route::get('/me', [AuthController::class, 'me']);

        // Admin user management
        Route::middleware('role:admin')->group(function () {
            Route::apiResource('users', UserController::class);
            Route::patch('/users/{user}/activate', [UserController::class, 'activate']);
            Route::patch('/users/{user}/suspend', [UserController::class, 'suspend']);

            // Admin job-title management (jobs table backing employee profiles)
            Route::apiResource('jobs', JobController::class);

            // Admin parcel-type catalog + customer requests for new types
            Route::get('/admin/parcel-types', [AdminParcelTypeController::class, 'index']);
            Route::post('/admin/parcel-types', [AdminParcelTypeController::class, 'store']);
            Route::put('/admin/parcel-types/{parcelType}', [AdminParcelTypeController::class, 'update']);
            Route::patch('/admin/parcel-types/{parcelType}', [AdminParcelTypeController::class, 'update']);
            Route::delete('/admin/parcel-types/{parcelType}', [AdminParcelTypeController::class, 'destroy']);
            Route::get('/admin/parcel-types/requests', [AdminParcelTypeRequestController::class, 'index']);
            Route::post('/admin/parcel-types/requests/{request}/approve', [AdminParcelTypeRequestController::class, 'approve']);
            Route::post('/admin/parcel-types/requests/{request}/reject', [AdminParcelTypeRequestController::class, 'reject']);

            // Admin locations & pricing management (branches, cities, districts, shipping prices)
            Route::apiResource('branches', BranchController::class);
            Route::apiResource('cities', CityController::class);
            Route::apiResource('districts', DistrictController::class);
            Route::apiResource('prices', ShippingPriceController::class);

            // Admin fleet management (vehicles + driver list)
            Route::apiResource('vehicles', VehicleController::class);
            Route::get('/admin/vehicle-types', [VehicleTypeController::class, 'index']);
            Route::post('/admin/vehicle-types', [VehicleTypeController::class, 'store']);
            Route::delete('/admin/vehicle-types/{vehicleType}', [VehicleTypeController::class, 'destroy']);
            Route::get('/drivers', [DriverController::class, 'index']);

            // Admin analytics (dashboard KPIs + reports)
            Route::get('/admin/dashboard', AdminDashboardController::class);
            Route::get('/admin/reports/branches', [AdminReportController::class, 'branches']);
            Route::get('/admin/reports/shipments', [AdminReportController::class, 'shipments']);
            Route::get('/admin/reports/revenue', [AdminReportController::class, 'revenue']);

            // Admin activity log: every operation in the system
            Route::get('/admin/activity-logs', [ActivityLogController::class, 'index']);

            // Admin shipment status actions (cancel / hold / resume)
            Route::post('/admin/shipments/{shipment}/cancel', [AdminShipmentController::class, 'cancel']);
            Route::post('/admin/shipments/{shipment}/uncancel', [AdminShipmentController::class, 'uncancel']);
            Route::post('/admin/shipments/{shipment}/hold', [AdminShipmentController::class, 'hold']);
            Route::post('/admin/shipments/{shipment}/resume', [AdminShipmentController::class, 'resume']);
        });

        // Employee management (profiles linked 1:1 to employee users):
        // admins manage any branch; branch managers manage the employees
        // of their own branch (list/show/create/update). Deletion stays
        // admin-only.
        Route::middleware('role:admin,branch_manager')->group(function () {
            Route::apiResource('employees', EmployeeController::class)->except(['destroy']);
        });
        Route::middleware('role:admin')->group(function () {
            Route::delete('/employees/{employee}', [EmployeeController::class, 'destroy']);
        });

        // Pickup-scheduling dates for a branch (holidays + closed days
        // excluded; any authenticated active user)
        Route::get('/branches/{branch}/available-dates', [AvailableDatesController::class, 'show']);

        // Branch schedules (holidays + working days): admins manage any
        // branch, branch managers only their own branch
        Route::middleware('role:admin,branch_manager')->group(function () {
            Route::apiResource('holidays', HolidayController::class)->only(['index', 'store', 'destroy']);
            Route::get('/working-days', [WorkingDayController::class, 'index']);
            Route::post('/working-days', [WorkingDayController::class, 'store']);
        });

        // Shared notifications (every authenticated active user — staff
        // included; the store is keyed by user_id)
        Route::get('/notifications', [NotificationController::class, 'index']);
        Route::post('/notifications/read-all', [NotificationController::class, 'markAllRead']);
        Route::post('/notifications/{notification}/read', [NotificationController::class, 'markRead']);

        // Trips management (admin + branch employees + branch managers of
        // their own branch; fine-grained branch authorization lives in the
        // trip use cases)
        Route::middleware('role:admin,employee,branch_manager')->group(function () {
            Route::apiResource('trips', TripController::class);
            Route::post('/trips/{trip}/shipments', [TripController::class, 'assignShipment']);
            Route::delete('/trips/{trip}/shipments/{shipment}', [TripController::class, 'unassignShipment']);
        });

        // Trip lifecycle transitions (branch employees and branch managers,
        // the assigned driver, and — for cancellation — admins; enforced
        // per action in use cases)
        Route::middleware('role:admin,employee,branch_manager,driver')->group(function () {
            Route::post('/trips/{trip}/depart', [TripController::class, 'depart']);
            Route::post('/trips/{trip}/cancel', [TripController::class, 'cancel']);
        });

        // Destination receipt: arrival IS the destination-branch receipt,
        // and the warehouse keeper of the destination branch is a receipt
        // party alongside the driver and the branch staff.
        Route::middleware('role:admin,employee,branch_manager,driver,warehouse_keeper')->group(function () {
            Route::post('/trips/{trip}/arrive', [TripController::class, 'arrive']);
        });

        // Source-branch handover to the driver: a branch employee or a
        // warehouse keeper of the source branch verifies the trip OTP.
        Route::middleware('role:employee,warehouse_keeper')->group(function () {
            Route::post('/trips/{trip}/verify-driver-handover', [TripController::class, 'verifyDriverHandover']);
        });

        // Driver self vehicle(s) + own trips
        Route::middleware('role:driver')->group(function () {
            Route::get('/driver/vehicle', [DriverVehicleController::class, 'show']);
            Route::get('/driver/trips', [DriverTripController::class, 'index']);
            Route::get('/driver/trips/{trip}', [DriverTripController::class, 'show']);
        });

        // Employee self profile + branch shipment operations (search,
        // detail, warehouse transfer, in-branch creation) — everything is
        // scoped to the employee's own branch inside the handlers
        Route::middleware('role:employee')->group(function () {
            Route::get('/employee/profile', [EmployeeProfileController::class, 'show']);
            Route::get('/employee/shipments/search', [EmployeeShipmentController::class, 'search']);
            Route::get('/employee/shipments/{shipment}', [EmployeeShipmentController::class, 'show']);
            // Bulk first: the single-transfer route would otherwise shadow
            // it (Laravel matches routes in registration order).
            Route::post('/employee/shipments/transfer-to-warehouse', [EmployeeShipmentController::class, 'bulkTransferToWarehouse']);
            Route::post('/employee/shipments/{shipment}/transfer-to-warehouse', [EmployeeShipmentController::class, 'transferToWarehouse']);
            Route::post('/employee/shipments', [EmployeeShipmentController::class, 'store']);
        });

        // Warehouse keeper: pending transfers at their own branch + confirm,
        // plus the trips touching their branch (source handover + receipt)
        Route::middleware('role:warehouse_keeper')->group(function () {
            Route::get('/warehouse/transfers', [WarehouseTransferController::class, 'index']);
            Route::post('/warehouse/transfers/{transfer}/confirm', [WarehouseTransferController::class, 'confirm']);
            Route::get('/warehouse/trips', [KeeperTripController::class, 'index']);
            Route::get('/warehouse/trips/{trip}', [KeeperTripController::class, 'show']);
        });

        // Shipment custody handovers (branch employee receives at branch / final delivery)
        Route::middleware('role:employee')->group(function () {
            Route::post('/shipments/{shipment}/verify-branch-handover', [ShipmentCustodyController::class, 'verifyBranchHandover']);
        });
        Route::middleware('role:courier,employee')->group(function () {
            Route::post('/shipments/{shipment}/verify-delivery', [ShipmentCustodyController::class, 'verifyDelivery']);
        });

        // Courier assignment (admin, or an employee / branch manager of
        // the branch that organizes the pickup / the delivery)
        Route::middleware('role:admin,employee,branch_manager')->group(function () {
            Route::get('/branch/pickup-queue', [PickupQueueController::class, 'index']);
            Route::get('/branch-manager/pickup-tracking', [BranchPickupTrackingController::class, 'index']);
            Route::post('/shipments/{shipment}/assign-pickup-courier', [ShipmentCourierAssignmentController::class, 'assignPickupCourier']);
            Route::post('/shipments/{shipment}/assign-delivery-courier', [ShipmentCourierAssignmentController::class, 'assignDeliveryCourier']);
        });

        // Courier self tasks (pickup from the sender, delivery to the recipient)
        Route::middleware('role:courier')->group(function () {
            Route::get('/courier/tasks', [CourierTaskController::class, 'index']);
            Route::get('/courier/tasks/{shipment}', [CourierTaskController::class, 'show']);
            Route::post('/courier/tasks/{shipment}/verify-pickup', [CourierTaskController::class, 'verifyPickup']);
            Route::post('/courier/tasks/{shipment}/start-delivery', [CourierTaskController::class, 'startDelivery']);
        });

        // Customer resource CRUD (admin / owner-scoped)
        Route::apiResource('customers', CustomerController::class);

        // Customer mobile app feature endpoints
        Route::prefix('customer')->group(function () {
            // Recipient lookup + parcel-type requests (customers only)
            Route::middleware('role:customer')->group(function () {
                Route::get('/recipients/search', [RecipientController::class, 'search']);
                Route::post('/parcel-types/request', [CustomerParcelTypeRequestController::class, 'store']);
            });

            // Home dashboard (stats + latest shipments + unread count)
            Route::get('/dashboard', CustomerDashboardController::class);

            // Profile & address update
            Route::get('/profile', [CustomerProfileController::class, 'show']);
            Route::put('/profile', [CustomerProfileController::class, 'update']);
            Route::patch('/profile', [CustomerProfileController::class, 'update']);

            // Phone OTP verification
            Route::post('/phone/send-otp', [CustomerOtpController::class, 'send'])->middleware('throttle:5,1');
            Route::post('/phone/verify-otp', [CustomerOtpController::class, 'verify'])->middleware('throttle:10,1');

            // Saved addresses
            Route::get('/addresses', [CustomerAddressController::class, 'index']);
            Route::post('/addresses', [CustomerAddressController::class, 'store']);
            Route::put('/addresses/{address}', [CustomerAddressController::class, 'update']);
            Route::delete('/addresses/{address}', [CustomerAddressController::class, 'destroy']);

            // Shipments lifecycle (create wizard, history/search/filter, track, favorite, verify receipt)
            Route::get('/shipments', [CustomerShipmentController::class, 'index']);
            Route::post('/shipments', [CustomerShipmentController::class, 'store']);
            Route::get('/shipments/track/{trackingNumber}', [CustomerShipmentController::class, 'track']);
            Route::get('/shipments/{shipment}', [CustomerShipmentController::class, 'show']);
            Route::put('/shipments/{shipment}', [CustomerShipmentController::class, 'update']);
            Route::patch('/shipments/{shipment}', [CustomerShipmentController::class, 'update']);
            Route::delete('/shipments/{shipment}', [CustomerShipmentController::class, 'destroy']);
            Route::post('/shipments/{shipment}/cancel', [CustomerShipmentController::class, 'cancel']);
            Route::post('/shipments/{shipment}/uncancel', [CustomerShipmentController::class, 'uncancel']);
            Route::post('/shipments/{shipment}/favorite', [CustomerShipmentController::class, 'toggleFavorite']);
            Route::post('/shipments/{shipment}/verify-receipt', [CustomerShipmentController::class, 'verifyReceipt']);

            // Home delivery (request once the shipment reaches the
            // destination branch, cancel while it still waits there)
            Route::post('/shipments/{shipment}/request-home-delivery', [CustomerHomeDeliveryController::class, 'request']);
            Route::post('/shipments/{shipment}/cancel-home-delivery', [CustomerHomeDeliveryController::class, 'cancel']);

            // Notifications
            Route::get('/notifications', [CustomerNotificationController::class, 'index']);
            Route::patch('/notifications/{notification}/read', [CustomerNotificationController::class, 'markRead']);
            Route::post('/notifications/read-all', [CustomerNotificationController::class, 'markAllRead']);
        });
    });
});
