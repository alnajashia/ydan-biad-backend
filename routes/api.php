<?php

use App\Features\Customers\Presentation\Http\Controllers\CourierTaskController;
use App\Features\Customers\Presentation\Http\Controllers\CustomerAddressController;
use App\Features\Customers\Presentation\Http\Controllers\CustomerController;
use App\Features\Customers\Presentation\Http\Controllers\CustomerDashboardController;
use App\Features\Customers\Presentation\Http\Controllers\CustomerHomeDeliveryController;
use App\Features\Customers\Presentation\Http\Controllers\CustomerNotificationController;
use App\Features\Customers\Presentation\Http\Controllers\CustomerOtpController;
use App\Features\Customers\Presentation\Http\Controllers\CustomerProfileController;
use App\Features\Customers\Presentation\Http\Controllers\CustomerReferenceController;
use App\Features\Customers\Presentation\Http\Controllers\CustomerShipmentController;
use App\Features\Customers\Presentation\Http\Controllers\EmployeeShipmentController;
use App\Features\Customers\Presentation\Http\Controllers\NotificationController;
use App\Features\Customers\Presentation\Http\Controllers\ShipmentCourierAssignmentController;
use App\Features\Customers\Presentation\Http\Controllers\ShipmentCustodyController;
use App\Features\Employees\Presentation\Http\Controllers\EmployeeController;
use App\Features\Employees\Presentation\Http\Controllers\EmployeeProfileController;
use App\Features\Employees\Presentation\Http\Controllers\JobController;
use App\Features\Fleet\Presentation\Http\Controllers\DriverController;
use App\Features\Fleet\Presentation\Http\Controllers\DriverVehicleController;
use App\Features\Fleet\Presentation\Http\Controllers\VehicleController;
use App\Features\Locations\Presentation\Http\Controllers\BranchController;
use App\Features\Locations\Presentation\Http\Controllers\CityController;
use App\Features\Locations\Presentation\Http\Controllers\DistrictController;
use App\Features\Locations\Presentation\Http\Controllers\ShippingPriceController;
use App\Features\Reports\Presentation\Http\Controllers\AdminDashboardController;
use App\Features\Reports\Presentation\Http\Controllers\AdminReportController;
use App\Features\Trips\Presentation\Http\Controllers\DriverTripController;
use App\Features\Trips\Presentation\Http\Controllers\TripController;
use App\Features\Users\Infrastructure\Persistence\Mappers\UserMapper;
use App\Features\Users\Presentation\Http\Controllers\AuthController;
use App\Features\Users\Presentation\Http\Controllers\UserController;
use App\Features\Users\Presentation\Http\Resources\UserResource;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;

// Public auth endpoints (Sanctum + rotating refresh tokens)
Route::post('/register', [AuthController::class, 'register'])->middleware('throttle:10,1');
Route::post('/login', [AuthController::class, 'login'])->middleware('throttle:5,1');
Route::post('/auth/refresh', [AuthController::class, 'refresh'])->middleware('throttle:5,1');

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

            // Admin employee management (profiles linked 1:1 to employee users)
            Route::apiResource('employees', EmployeeController::class);

            // Admin job-title management (jobs table backing employee profiles)
            Route::apiResource('jobs', JobController::class);

            // Admin locations & pricing management (branches, cities, districts, shipping prices)
            Route::apiResource('branches', BranchController::class);
            Route::apiResource('cities', CityController::class);
            Route::apiResource('districts', DistrictController::class);
            Route::apiResource('prices', ShippingPriceController::class);

            // Admin fleet management (vehicles + driver list)
            Route::apiResource('vehicles', VehicleController::class);
            Route::get('/drivers', [DriverController::class, 'index']);

            // Admin analytics (dashboard KPIs + reports)
            Route::get('/admin/dashboard', AdminDashboardController::class);
            Route::get('/admin/reports/branches', [AdminReportController::class, 'branches']);
            Route::get('/admin/reports/shipments', [AdminReportController::class, 'shipments']);
            Route::get('/admin/reports/revenue', [AdminReportController::class, 'revenue']);
        });

        // Shared notifications (every authenticated active user — staff
        // included; the store is keyed by user_id)
        Route::get('/notifications', [NotificationController::class, 'index']);
        Route::post('/notifications/read-all', [NotificationController::class, 'markAllRead']);
        Route::post('/notifications/{notification}/read', [NotificationController::class, 'markRead']);

        // Trips management (admin + branch employees; fine-grained branch
        // authorization lives in the trip use cases)
        Route::middleware('role:admin,employee')->group(function () {
            Route::apiResource('trips', TripController::class);
            Route::post('/trips/{trip}/shipments', [TripController::class, 'assignShipment']);
            Route::delete('/trips/{trip}/shipments/{shipment}', [TripController::class, 'unassignShipment']);
        });

        // Trip lifecycle transitions (branch employees, the assigned driver,
        // and — for cancellation — admins; enforced per action in use cases)
        Route::middleware('role:admin,employee,driver')->group(function () {
            Route::post('/trips/{trip}/depart', [TripController::class, 'depart']);
            Route::post('/trips/{trip}/arrive', [TripController::class, 'arrive']);
            Route::post('/trips/{trip}/cancel', [TripController::class, 'cancel']);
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
            Route::post('/employee/shipments/{shipment}/transfer-to-warehouse', [EmployeeShipmentController::class, 'transferToWarehouse']);
            Route::post('/employee/shipments', [EmployeeShipmentController::class, 'store']);
        });

        // Shipment custody handovers (branch employee receives at branch / final delivery)
        Route::middleware('role:employee')->group(function () {
            Route::post('/shipments/{shipment}/verify-branch-handover', [ShipmentCustodyController::class, 'verifyBranchHandover']);
        });
        Route::middleware('role:courier,employee')->group(function () {
            Route::post('/shipments/{shipment}/verify-delivery', [ShipmentCustodyController::class, 'verifyDelivery']);
        });

        // Courier assignment (admin, or an employee of the branch that
        // organizes the pickup / the delivery)
        Route::middleware('role:admin,employee')->group(function () {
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
