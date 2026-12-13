<?php

use App\Features\Audit\Application\Services\ActivityLogger;
use App\Features\Audit\Infrastructure\Persistence\Models\ActivityLog;
use App\Features\Customers\Infrastructure\Persistence\Models\Branch;
use App\Features\Customers\Infrastructure\Persistence\Models\City;
use App\Features\Employees\Infrastructure\Persistence\Models\Job;
use App\Features\Trips\Infrastructure\Persistence\Models\Trip;
use App\Features\Users\Application\DTOs\LoginDTO;
use App\Features\Users\Application\UseCases\LoginUserUseCase;
use App\Features\Users\Infrastructure\Persistence\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\ValidationException;
use Laravel\Sanctum\Sanctum;

uses(RefreshDatabase::class);

function activityLog(string $action, ?int $userId = null): ?ActivityLog
{
    return ActivityLog::query()
        ->where('action', $action)
        ->when($userId !== null, fn ($query) => $query->where('user_id', $userId))
        ->latest('id')
        ->first();
}

test('a courier pickup writes a shipment status change with actor and old/new status', function () {
    $source = tripsSourceBranch();
    $destination = tripsDestinationBranch();
    $shipment = courierTaskShipment($source, $destination);
    $courier = User::factory()->courier()->create();
    $shipment->update(['pickup_courier_id' => $courier->id]);

    Sanctum::actingAs($courier);

    $this->postJson("/api/courier/tasks/{$shipment->id}/verify-pickup", [
        'code' => '654321',
    ])->assertOk();

    $log = activityLog('shipment.status_changed', $courier->id);

    expect($log)->not->toBeNull()
        ->and($log->auditable_id)->toBe($shipment->id)
        ->and($log->table_name)->toBe('shipments')
        ->and($log->old_values['status'])->toBe('awaiting_pickup')
        ->and($log->new_values['status'])->toBe('to_source_branch');

    $shipment->refresh();

    expect($shipment->updated_by)->toBe($courier->id);
});

test('a failed login writes a log and never stores the password', function () {
    User::factory()->create(['phone' => '777123456']);

    $this->postJson('/api/login', [
        'phone' => '777123456',
        'password' => 'wrong-password-xyz',
    ])->assertUnprocessable();

    $log = activityLog('auth.login_failed');

    expect($log)->not->toBeNull()
        ->and($log->user_id)->toBeNull()
        ->and($log->new_values['phone'])->toBe('777123456')
        ->and(json_encode($log->new_values))->not->toContain('wrong-password-xyz');
});

test('a successful login and logout are both logged', function () {
    $user = User::factory()->create(['phone' => '777123456']);

    $tokens = loginAs();

    $loginLog = activityLog('auth.login', $user->id);

    expect($loginLog)->not->toBeNull()
        ->and($loginLog->new_values['phone'])->toBe('777123456');

    $this->withHeaders(['Authorization' => 'Bearer '.$tokens['access_token']])
        ->postJson('/api/logout')->assertOk();

    expect(activityLog('auth.logout', $user->id))->not->toBeNull();
});

test('registration writes an auth.register log', function () {
    Storage::fake('public');

    $this->post('/api/register', registerPayload())->assertCreated();

    $user = User::query()->where('phone', '777123456')->firstOrFail();

    $log = activityLog('auth.register', $user->id);

    expect($log)->not->toBeNull()
        ->and($log->new_values['phone'])->toBe('777123456');
});

test('phone code send and verify are logged, and a wrong code logs a failure', function () {
    $this->postJson('/api/auth/phone/send-code', ['phone' => '777555111'])->assertOk();

    expect(activityLog('phone.code_sent'))->not->toBeNull();

    $this->postJson('/api/auth/phone/verify', [
        'phone' => '777555111',
        'code' => '000000',
    ])->assertUnprocessable();

    $failed = activityLog('phone.code_verification_failed');

    expect($failed)->not->toBeNull()
        ->and($failed->new_values['reason'])->toBe('wrong_code')
        ->and(json_encode($failed->new_values))->not->toContain('000000');
});

test('five failed logins for one phone raise a security.suspicious event', function () {
    $useCase = app(LoginUserUseCase::class);

    for ($i = 0; $i < 5; $i++) {
        try {
            $useCase->execute(LoginDTO::toDto([
                'phone' => '777000999',
                'password' => 'wrong-password',
            ]));
        } catch (ValidationException) {
            // Expected: the phone is not registered.
        }
    }

    expect(ActivityLog::query()->where('action', 'auth.login_failed')->count())->toBe(5)
        ->and(activityLog('security.suspicious'))->not->toBeNull()
        ->and(activityLog('security.suspicious')->new_values['failed_attempts'])->toBe(5);
});

test('a 403 writes a security.forbidden log', function () {
    $customer = User::factory()->create();

    Sanctum::actingAs($customer);

    $this->getJson('/api/admin/activity-logs')->assertForbidden();

    $log = activityLog('security.forbidden', $customer->id);

    expect($log)->not->toBeNull()
        ->and($log->new_values['path'])->toBe('api/admin/activity-logs')
        ->and($log->new_values['method'])->toBe('GET');
});

test('an admin can list logs and filter by action, user and date range', function () {
    $admin = User::factory()->admin()->create();
    $user = User::factory()->create(['phone' => '777123456']);

    loginAs();
    loginAs();

    Sanctum::actingAs($admin);

    $all = $this->getJson('/api/admin/activity-logs')->assertOk();

    expect($all->json('data'))->not->toBeEmpty();

    $byAction = $this->getJson('/api/admin/activity-logs?action=auth.login')->assertOk();
    $actions = collect($byAction->json('data'))->pluck('action')->unique()->all();

    expect($actions)->toBe(['auth.login']);

    $byUser = $this->getJson("/api/admin/activity-logs?user_id={$user->id}&action=auth.login")->assertOk();

    expect($byUser->json('meta.total'))->toBe(2);

    $byDate = $this->getJson('/api/admin/activity-logs?from='.now()->toDateString().'&to='.now()->toDateString())->assertOk();

    expect($byDate->json('meta.total'))->toBeGreaterThan(0);

    $empty = $this->getJson('/api/admin/activity-logs?action=does.not.exist')->assertOk();

    expect($empty->json('meta.total'))->toBe(0);
});

test('a non-admin cannot list the activity log', function () {
    Sanctum::actingAs(User::factory()->create());

    $this->getJson('/api/admin/activity-logs')->assertForbidden();
});

test('sensitive keys are redacted from stored log values', function () {
    $logger = app(ActivityLogger::class);

    $logger->log(null, 'test.redaction', null, [], [
        'phone' => '777123456',
        'password' => 'secret-password',
        'otp_code' => '123456',
        'nested' => ['token' => 'abc', 'code' => '999999', 'safe' => 'keep-me'],
    ]);

    $log = activityLog('test.redaction');

    expect($log)->not->toBeNull()
        ->and($log->new_values['password'])->toBe('[redacted]')
        ->and($log->new_values['otp_code'])->toBe('[redacted]')
        ->and($log->new_values['nested']['token'])->toBe('[redacted]')
        ->and($log->new_values['nested']['code'])->toBe('[redacted]')
        ->and($log->new_values['nested']['safe'])->toBe('keep-me')
        ->and(json_encode($log->new_values))->not->toContain('secret-password');
});

test('trip depart writes trip.departed without the OTP and stamps updated_by', function () {
    $source = tripsSourceBranch();
    $destination = tripsDestinationBranch();
    $driver = User::factory()->driver()->create();
    $trip = tripsApiCreateTrip($driver, $source->id, $destination->id);
    $shipment = tripsShipment($source, $destination);

    Sanctum::actingAs(User::factory()->admin()->create());
    $this->postJson("/api/trips/{$trip['id']}/shipments", ['shipment_id' => $shipment->id])->assertOk();

    Sanctum::actingAs($driver);

    $otp = $this->postJson("/api/trips/{$trip['id']}/depart")
        ->assertOk()
        ->json('otp_code');

    $log = activityLog('trip.departed', $driver->id);

    expect($log)->not->toBeNull()
        ->and($log->auditable_id)->toBe($trip['id'])
        ->and($log->old_values['status'])->toBe('scheduled')
        ->and($log->new_values['status'])->toBe('in_progress')
        ->and($log->new_values['otp_generated'])->toBeTrue()
        ->and(json_encode($log->new_values))->not->toContain($otp)
        ->and(json_encode($log->old_values))->not->toContain($otp);

    expect(Trip::query()->findOrFail($trip['id'])->updated_by)->toBe($driver->id);

    $shipmentLog = activityLog('shipment.status_changed', $driver->id);

    expect($shipmentLog)->not->toBeNull()
        ->and($shipmentLog->new_values['status'])->toBe('in_transit');
});

test('a warehouse transfer confirmation writes both transfer and shipment logs', function () {
    $source = tripsSourceBranch();
    $destination = tripsDestinationBranch();
    $transfer = pendingTransfer($source, $destination);
    $keeper = tripsKeeperFor($source);

    Sanctum::actingAs($keeper);

    $this->postJson("/api/warehouse/transfers/{$transfer->id}/confirm")->assertOk();

    $confirmed = activityLog('warehouse.transfer_confirmed', $keeper->id);

    expect($confirmed)->not->toBeNull()
        ->and($confirmed->auditable_id)->toBe($transfer->id)
        ->and($confirmed->old_values['status'])->toBe('pending')
        ->and($confirmed->new_values['status'])->toBe('confirmed');

    $status = activityLog('shipment.status_changed', $keeper->id);

    expect($status)->not->toBeNull()
        ->and($status->old_values['status'])->toBe('at_source_branch')
        ->and($status->new_values['status'])->toBe('at_source_branch');
});

test('the observer logs generic creates and deletes as a safety net', function () {
    $admin = User::factory()->admin()->create();

    Sanctum::actingAs($admin);

    $city = City::query()
        ->firstOrCreate(['name_ar' => 'صنعاء'], ['name_en' => 'Sanaa']);

    $branch = Branch::query()->create([
        'name' => 'فرع السجل',
        'status' => 'active',
        'delivery_price' => 0,
        'city_id' => $city->id,
    ]);

    $created = activityLog('branch.created', $admin->id);

    expect($created)->not->toBeNull()
        ->and($created->auditable_id)->toBe($branch->id)
        ->and($branch->created_by)->toBe($admin->id);

    $job = Job::factory()->create(['name' => 'وظيفة السجل']);
    $jobId = $job->id;
    $job->delete();

    $deleted = activityLog('job.deleted', $admin->id);

    expect($deleted)->not->toBeNull()
        ->and($deleted->auditable_id)->toBe($jobId)
        ->and($deleted->old_values['name'])->toBe('وظيفة السجل');
});

test('admin activation and suspension are logged with old and new status', function () {
    $admin = User::factory()->admin()->create();
    $target = User::factory()->suspended()->create();

    Sanctum::actingAs($admin);

    $this->patchJson("/api/users/{$target->id}/activate")->assertOk();

    $activated = activityLog('admin.user_activated', $admin->id);

    expect($activated)->not->toBeNull()
        ->and($activated->auditable_id)->toBe($target->id)
        ->and($activated->old_values['status'])->toBe('suspended')
        ->and($activated->new_values['status'])->toBe('active');

    $this->patchJson("/api/users/{$target->id}/suspend")->assertOk();

    $suspended = activityLog('admin.user_suspended', $admin->id);

    expect($suspended)->not->toBeNull()
        ->and($suspended->old_values['status'])->toBe('active')
        ->and($suspended->new_values['status'])->toBe('suspended');
});

test('a status change is logged exactly once, not duplicated by the observer', function () {
    $source = tripsSourceBranch();
    $destination = tripsDestinationBranch();
    $shipment = courierTaskShipment($source, $destination);
    $courier = User::factory()->courier()->create();
    $shipment->update(['pickup_courier_id' => $courier->id]);

    Sanctum::actingAs($courier);

    $this->postJson("/api/courier/tasks/{$shipment->id}/verify-pickup", [
        'code' => '654321',
    ])->assertOk();

    // The two setup updates (pickup details, courier assignment) are
    // generic shipment.updated rows; the status change itself must not
    // add another one — it is covered by shipment.status_changed alone.
    $genericUpdates = ActivityLog::query()
        ->where('auditable_id', $shipment->id)
        ->where('table_name', 'shipments')
        ->where('action', 'shipment.updated')
        ->get();

    expect($genericUpdates->contains(fn ($log) => isset($log->new_values['status'])))->toBeFalse()
        ->and(ActivityLog::query()
            ->where('auditable_id', $shipment->id)
            ->where('action', 'shipment.status_changed')
            ->count())->toBe(1);
});
