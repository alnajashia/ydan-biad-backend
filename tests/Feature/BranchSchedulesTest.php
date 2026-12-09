<?php

use App\Features\Customers\Infrastructure\Persistence\Models\Branch;
use App\Features\Customers\Infrastructure\Persistence\Models\Holiday;
use App\Features\Customers\Infrastructure\Persistence\Models\WorkingDay;
use App\Features\Employees\Infrastructure\Persistence\Models\Employee;
use App\Features\Users\Domain\Enums\UserRole;
use App\Features\Users\Infrastructure\Persistence\Models\User;
use Carbon\Carbon;
use Database\Seeders\BranchScheduleSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Sanctum\Sanctum;

uses(RefreshDatabase::class);

function tripsManagerFor(Branch $branch): User
{
    $user = User::factory()->create(['role' => UserRole::BranchManager]);
    Employee::factory()->create(['user_id' => $user->id, 'branch_id' => $branch->id]);

    return $user;
}

function nextWeekday(int $weekday, int $skipWeeks = 0): Carbon
{
    $date = Carbon::today()->next($weekday);

    return $skipWeeks > 0 ? $date->addWeeks($skipWeeks) : $date;
}

test('an admin can create a global holiday and a branch holiday', function () {
    $branch = tripsSourceBranch();
    Sanctum::actingAs(User::factory()->admin()->create());

    $this->postJson('/api/holidays', [
        'branch_id' => null,
        'date' => nextWeekday(6)->toDateString(),
        'name' => 'عطلة رسمية',
    ])->assertCreated()->assertJsonPath('holiday.branch_id', null);

    $this->postJson('/api/holidays', [
        'branch_id' => $branch->id,
        'date' => nextWeekday(0)->toDateString(),
        'name' => 'عطلة فرع',
    ])->assertCreated()->assertJsonPath('holiday.branch_id', $branch->id);
});

test('a duplicate holiday on the same date and branch is rejected', function () {
    $branch = tripsSourceBranch();
    Holiday::factory()->create(['branch_id' => $branch->id, 'date' => nextWeekday(6)->toDateString()]);
    Sanctum::actingAs(User::factory()->admin()->create());

    $this->postJson('/api/holidays', [
        'branch_id' => $branch->id,
        'date' => nextWeekday(6)->toDateString(),
        'name' => 'مكررة',
    ])->assertUnprocessable()->assertJsonValidationErrors('date');
});

test('a branch manager creates holidays for their own branch only', function () {
    $own = tripsSourceBranch();
    $other = tripsDestinationBranch();
    Sanctum::actingAs(tripsManagerFor($own));

    // Omitting the branch defaults to the manager's own branch.
    $this->postJson('/api/holidays', [
        'date' => nextWeekday(6)->toDateString(),
        'name' => 'عطلة فرعي',
    ])->assertCreated()->assertJsonPath('holiday.branch_id', $own->id);

    $this->postJson('/api/holidays', [
        'branch_id' => $other->id,
        'date' => nextWeekday(0)->toDateString(),
        'name' => 'عطلة فرع آخر',
    ])->assertForbidden();
});

test('a branch manager cannot delete a global holiday or another branch holiday', function () {
    $own = tripsSourceBranch();
    $other = tripsDestinationBranch();
    $global = Holiday::factory()->create(['branch_id' => null, 'date' => nextWeekday(6)->toDateString()]);
    $foreign = Holiday::factory()->create(['branch_id' => $other->id, 'date' => nextWeekday(0)->toDateString()]);
    $mine = Holiday::factory()->create(['branch_id' => $own->id, 'date' => nextWeekday(1)->toDateString()]);
    Sanctum::actingAs(tripsManagerFor($own));

    $this->deleteJson("/api/holidays/{$global->id}")->assertForbidden();
    $this->deleteJson("/api/holidays/{$foreign->id}")->assertForbidden();
    $this->deleteJson("/api/holidays/{$mine->id}")->assertOk();
});

test('an employee cannot manage branch schedules', function () {
    Sanctum::actingAs(tripsEmployeeFor(tripsSourceBranch()));

    $this->postJson('/api/holidays', [
        'date' => nextWeekday(6)->toDateString(),
        'name' => 'عطلة',
    ])->assertForbidden();
});

test('working days list always shows the full week with defaults', function () {
    $branch = tripsSourceBranch();
    Sanctum::actingAs(User::factory()->admin()->create());

    $response = $this->getJson("/api/working-days?branch_id={$branch->id}")
        ->assertOk()
        ->assertJsonCount(7, 'working_days');

    // Friday (weekday 5) is closed by default; Saturday (6) is open.
    expect($response->json('working_days.5.is_open'))->toBeFalse()
        ->and($response->json('working_days.6.is_open'))->toBeTrue()
        ->and($response->json('working_days.6.open_time'))->toBe('08:00');
});

test('a branch manager can close a weekday for their own branch only', function () {
    $own = tripsSourceBranch();
    $other = tripsDestinationBranch();
    Sanctum::actingAs(tripsManagerFor($own));

    $this->postJson('/api/working-days', [
        'branch_id' => $own->id,
        'weekday' => 6,
        'is_open' => false,
    ])->assertOk()->assertJsonPath('working_day.is_open', false);

    $this->postJson('/api/working-days', [
        'branch_id' => $other->id,
        'weekday' => 6,
        'is_open' => false,
    ])->assertForbidden();
});

test('available dates exclude Fridays, holidays and closed weekdays', function () {
    $branch = tripsSourceBranch();
    $saturday = nextWeekday(6);
    Holiday::factory()->create(['branch_id' => $branch->id, 'date' => $saturday->toDateString()]);
    Holiday::factory()->create(['branch_id' => null, 'date' => nextWeekday(0)->toDateString()]);
    WorkingDay::factory()->create([
        'branch_id' => $branch->id,
        'weekday' => 1,
        'is_open' => false,
    ]);
    Sanctum::actingAs(User::factory()->create());

    $response = $this->getJson("/api/branches/{$branch->id}/available-dates?days=14")->assertOk();
    $dates = collect($response->json('dates'))->pluck('date')->all();

    // No Friday, no branch holiday (Saturday), no global holiday (Sunday),
    // no closed Monday.
    foreach ($dates as $date) {
        expect(Carbon::parse($date)->dayOfWeek)->not->toBe(5);
    }
    expect($dates)->not->toContain($saturday->toDateString())
        ->and($dates)->not->toContain(nextWeekday(0)->toDateString())
        ->and($dates)->not->toContain(nextWeekday(1)->toDateString())
        // 14 days minus 2 Fridays, 1 branch-holiday Saturday, 1 global-
        // holiday Sunday and 2 closed Mondays.
        ->and(count($dates))->toBe(14 - 6);
});

test('the branch schedule seeder creates the default week for every branch', function () {
    $branch = tripsSourceBranch();
    $this->seed(BranchScheduleSeeder::class);

    expect(WorkingDay::query()->where('branch_id', $branch->id)->count())->toBe(7)
        ->and(WorkingDay::query()->where('branch_id', $branch->id)->where('weekday', 5)->value('is_open'))->toBeFalse();
});
