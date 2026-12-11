<?php

use App\Models\Event;
use App\Models\FiscalLedger;
use App\Models\Shift;
use App\Models\User;
use App\Models\VolunteerHours;
use Database\Seeders\ManualHoursApprovalSeeder;

beforeEach(function () {
    $this->manager = User::factory()->create(['permissions' => ['Manage Volunteer Events']]);

    $this->event = Event::factory()->create([
        'auto_credit_hours' => false,
        'start_date' => now()->subDays(2),
        'end_date' => now()->subDay(),
    ]);

    $this->pastShift = Shift::factory()->create([
        'event_id' => $this->event->id,
        'name' => 'Setup Crew',
        'start_time' => now()->subDays(2)->setTime(9, 0),
        'end_time' => now()->subDays(2)->setTime(12, 0),
        'double_hours' => false,
    ]);

    $this->volunteer = User::factory()->create();
    $this->otherVolunteer = User::factory()->create();
    $this->pastShift->users()->attach([$this->volunteer->id, $this->otherVolunteer->id]);
});

it('shows every signup and its credit status', function () {
    $this->actingAs($this->manager)
        ->get(route('admin.events.hours', $this->event))
        ->assertSuccessful()
        ->assertSee('Setup Crew')
        ->assertSee($this->volunteer->name)
        ->assertSee('Awaiting approval')
        ->assertSee('disabled</strong> for this event', false);
});

it('forbids users who cannot manage the event', function () {
    $this->actingAs(User::factory()->create())
        ->get(route('admin.events.hours', $this->event))
        ->assertForbidden();

    $this->actingAs(User::factory()->create())
        ->post(route('admin.events.hours.credit', $this->event), [
            'signups' => ["{$this->pastShift->id}:{$this->volunteer->id}"],
        ])
        ->assertForbidden();

    expect(VolunteerHours::count())->toBe(0);
});

it('credits only the selected volunteers', function () {
    $this->actingAs($this->manager)
        ->post(route('admin.events.hours.credit', $this->event), [
            'signups' => ["{$this->pastShift->id}:{$this->volunteer->id}"],
        ])
        ->assertRedirect()
        ->assertSessionHas('success');

    $hours = VolunteerHours::where('user_id', $this->volunteer->id)->sole();
    expect((float) $hours->hours)->toBe(3.0)
        ->and($hours->description)->toContain('Setup Crew')
        ->and($hours->notes)->toContain('Manually approved by '.$this->manager->name);

    expect($this->pastShift->users()->find($this->volunteer->id)->pivot->hours_logged_at)->not->toBeNull();
    expect(VolunteerHours::where('user_id', $this->otherVolunteer->id)->exists())->toBeFalse();

    $this->assertDatabaseHas('audit_logs', [
        'action' => 'shift_volunteer_hours_credited',
        'auditable_id' => $this->event->id,
    ]);
});

it('bulk credits multiple volunteers and doubles hours on double-hour shifts', function () {
    $this->pastShift->update(['double_hours' => true]);
    $ledger = FiscalLedger::factory()->create([
        'start_date' => now()->subYear(),
        'end_date' => now()->addYear(),
    ]);

    $this->actingAs($this->manager)
        ->post(route('admin.events.hours.credit', $this->event), [
            'signups' => [
                "{$this->pastShift->id}:{$this->volunteer->id}",
                "{$this->pastShift->id}:{$this->otherVolunteer->id}",
            ],
        ])
        ->assertSessionHas('success');

    $records = VolunteerHours::all();
    expect($records)->toHaveCount(2)
        ->and($records->every(fn ($record) => (float) $record->hours === 6.0))->toBeTrue()
        ->and($records->every(fn ($record) => $record->fiscal_ledger_id === $ledger->id))->toBeTrue()
        ->and($records->first()->description)->toStartWith('[VOL][DBL]');
});

it('never credits the same signup twice', function () {
    $payload = ['signups' => ["{$this->pastShift->id}:{$this->volunteer->id}"]];

    $this->actingAs($this->manager)->post(route('admin.events.hours.credit', $this->event), $payload);
    $this->actingAs($this->manager)
        ->post(route('admin.events.hours.credit', $this->event), $payload)
        ->assertSessionHas('error');

    expect(VolunteerHours::count())->toBe(1);
});

it('skips no-shows, unfinished shifts, and signups from other events', function () {
    $this->pastShift->users()->updateExistingPivot($this->otherVolunteer->id, ['no_show' => true]);

    $futureShift = Shift::factory()->create([
        'event_id' => $this->event->id,
        'start_time' => now()->addDay(),
        'end_time' => now()->addDay()->addHours(2),
    ]);
    $futureShift->users()->attach($this->volunteer->id);

    $foreignShift = Shift::factory()->create([
        'start_time' => now()->subDays(3),
        'end_time' => now()->subDays(3)->addHours(2),
    ]);
    $foreignShift->users()->attach($this->volunteer->id);

    $this->actingAs($this->manager)
        ->post(route('admin.events.hours.credit', $this->event), [
            'signups' => [
                "{$this->pastShift->id}:{$this->otherVolunteer->id}",
                "{$futureShift->id}:{$this->volunteer->id}",
                "{$foreignShift->id}:{$this->volunteer->id}",
            ],
        ])
        ->assertSessionHas('error');

    expect(VolunteerHours::count())->toBe(0);
});

it('validates the selected signups', function (array $payload) {
    $this->actingAs($this->manager)
        ->post(route('admin.events.hours.credit', $this->event), $payload)
        ->assertSessionHasErrors();

    expect(VolunteerHours::count())->toBe(0);
})->with([
    'nothing selected' => [[]],
    'empty selection' => [['signups' => []]],
    'malformed pair' => [['signups' => ['abc']]],
]);

it('still auto-credits via the nightly command for auto-credit events', function () {
    $this->event->update(['auto_credit_hours' => true, 'end_date' => now()->subDay()]);

    $this->artisan('volunteer:log-shift-hours')->assertSuccessful();

    expect(VolunteerHours::count())->toBe(2);
});

it('seeds a demo event covering every approval status', function () {
    $this->seed(ManualHoursApprovalSeeder::class);

    $event = Event::where('name', ManualHoursApprovalSeeder::EVENT_NAME)->sole();

    $this->actingAs(User::factory()->admin()->create())
        ->get(route('admin.events.hours', $event))
        ->assertSuccessful()
        ->assertSee('Awaiting approval')
        ->assertSee('Credited')
        ->assertSee('No-show')
        ->assertSee('Upcoming');
});

it('shows no-show toggles for uncredited signups only', function () {
    $this->pastShift->creditHoursFor($this->volunteer);
    $this->pastShift->users()->updateExistingPivot($this->otherVolunteer->id, ['no_show' => true]);

    $noShowUrl = fn (User $user): string => str_replace('/', '\\/', route('admin.events.shifts.no-show', [$this->event, $this->pastShift, $user]));

    $this->actingAs($this->manager)
        ->get(route('admin.events.hours', $this->event))
        ->assertSuccessful()
        ->assertSee('Undo No Show')
        ->assertSee($noShowUrl($this->otherVolunteer), false)
        ->assertDontSee($noShowUrl($this->volunteer), false);
});

it('lets the event owner and its editors approve hours without global event permissions', function (string $role) {
    $user = User::factory()->create();

    if ($role === 'owner') {
        $this->event->update(['created_by' => $user->id]);
    } else {
        $this->event->editors()->attach($user->id);
    }

    $this->actingAs($user)
        ->get(route('admin.events.hours', $this->event))
        ->assertSuccessful();

    $this->actingAs($user)
        ->post(route('admin.events.hours.credit', $this->event), [
            'signups' => ["{$this->pastShift->id}:{$this->volunteer->id}"],
        ])
        ->assertSessionHas('success');

    expect(VolunteerHours::where('user_id', $this->volunteer->id)->exists())->toBeTrue();
})->with(['owner', 'editor']);
