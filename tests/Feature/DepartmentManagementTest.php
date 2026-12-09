<?php

use App\Models\AuditLog;
use App\Models\Department;
use App\Models\Event;
use App\Models\FiscalLedger;
use App\Models\Shift;
use App\Models\User;
use App\Models\VolunteerHours;

beforeEach(function () {
    $this->department = Department::factory()->create(['name' => 'Operations']);
    $this->head = User::factory()->create([
        'name' => 'Department Head',
        'admin' => false,
        'onboarded_at' => now(),
    ]);
    $this->department->heads()->attach($this->head);
});

it('allows a department head to view only their department workspace', function () {
    $otherDepartment = Department::factory()->create(['name' => 'Registration']);
    $member = User::factory()->create([
        'name' => 'Operations Volunteer',
        'email' => 'operations@example.com',
        'active' => true,
    ]);
    $outsider = User::factory()->create([
        'name' => 'Registration Volunteer',
        'email' => 'registration@example.com',
        'active' => true,
    ]);
    $this->department->users()->attach($member);
    $otherDepartment->users()->attach($outsider);

    $this->actingAs($this->head)
        ->get(route('departments.manage', $this->department))
        ->assertOk()
        ->assertSee('Manage Department')
        ->assertSee('Operations Volunteer')
        ->assertSee('operations@example.com')
        ->assertDontSee('Registration Volunteer')
        ->assertDontSee('registration@example.com');

    $this->actingAs($this->head)
        ->get(route('departments.manage', $otherDepartment))
        ->assertForbidden();
});

it('allows administrators to manage any department', function () {
    $admin = User::factory()->admin()->create(['onboarded_at' => now()]);

    $this->actingAs($admin)
        ->get(route('departments.manage', $this->department))
        ->assertOk();
});

it('lets heads see member emails on profiles but not unrelated user emails', function () {
    FiscalLedger::factory()->create([
        'start_date' => now()->subMonth(),
        'end_date' => now()->addMonth(),
    ]);
    $member = User::factory()->create(['email' => 'member@example.com']);
    $outsider = User::factory()->create(['email' => 'outsider@example.com']);
    $this->department->users()->attach($member);

    $this->actingAs($this->head)
        ->get(route('users.show', $member))
        ->assertOk()
        ->assertSee('member@example.com');

    $this->actingAs($this->head)
        ->get(route('users.show', $outsider))
        ->assertOk()
        ->assertDontSee('outsider@example.com');
});

it('shows department activity and upcoming assignments', function () {
    $ledger = FiscalLedger::factory()->create([
        'start_date' => now()->subMonth(),
        'end_date' => now()->addMonth(),
    ]);
    $member = User::factory()->create([
        'name' => 'Active Volunteer',
        'active' => true,
    ]);
    $this->department->users()->attach($member);

    VolunteerHours::query()->create([
        'user_id' => $member->id,
        'volunteer_date' => now()->subDay(),
        'primary_dept_id' => $this->department->id,
        'hours' => 4.5,
        'description' => 'Department work',
        'fiscal_ledger_id' => $ledger->id,
    ]);

    $event = Event::factory()->create([
        'name' => 'Future Convention',
        'start_date' => now()->addWeek(),
        'end_date' => now()->addWeek()->addDay(),
    ]);
    $shift = Shift::factory()->for($event)->create([
        'name' => 'Setup Crew',
        'start_time' => now()->addWeek(),
        'end_time' => now()->addWeek()->addHours(2),
    ]);
    $shift->users()->attach($member);

    $this->actingAs($this->head)
        ->get(route('departments.manage', $this->department))
        ->assertOk()
        ->assertSee('4.5')
        ->assertSee('Future Convention')
        ->assertSee('Setup Crew')
        ->assertSee('Active Volunteer');
});

it('creates a department-restricted staffing roster with heads as collaborators', function () {
    $otherHead = User::factory()->create([
        'name' => 'Other Department Head',
        'onboarded_at' => now(),
    ]);
    $this->department->heads()->attach($otherHead);

    $response = $this->actingAs($this->head)
        ->post(route('departments.staffing-rosters.store', $this->department), [
            'name' => 'Convention Coverage',
            'description' => 'Department staffing plan',
            'start_date' => now()->addWeek()->format('Y-m-d H:i:s'),
            'end_date' => now()->addWeek()->addHours(8)->format('Y-m-d H:i:s'),
            'location' => 'Main Hotel',
            'visibility' => 'internal',
        ]);

    $event = Event::query()->where('name', 'Convention Coverage')->firstOrFail();

    $response->assertRedirect(route('admin.events.shifts.index', $event));

    expect($event->created_by)->toBe($this->head->id)
        ->and($event->require_eligibility)->toBeTrue()
        ->and($event->requiredDepartments()->whereKey($this->department->id)->exists())->toBeTrue()
        ->and($event->requiredDepartments()->count())->toBe(1)
        ->and($event->editors()->whereKey($otherHead->id)->exists())->toBeTrue()
        ->and($event->editors()->whereKey($this->head->id)->exists())->toBeFalse();
});

it('shows roster creation as a full page to department heads', function () {
    $otherHead = User::factory()->create([
        'name' => 'Collaborating Head',
        'onboarded_at' => now(),
    ]);
    $this->department->heads()->attach($otherHead);

    $this->actingAs($this->head)
        ->get(route('departments.staffing-rosters.create', $this->department))
        ->assertOk()
        ->assertSee('Create a Staffing Coverage Roster')
        ->assertSee('Operations staffing roster')
        ->assertSee('Collaborating Head')
        ->assertSee(route('departments.staffing-rosters.store', $this->department), false);
});

it('prevents heads from creating a roster for another department', function () {
    $otherDepartment = Department::factory()->create();

    $this->actingAs($this->head)
        ->get(route('departments.staffing-rosters.create', $otherDepartment))
        ->assertForbidden();

    $this->actingAs($this->head)
        ->post(route('departments.staffing-rosters.store', $otherDepartment), [
            'name' => 'Unauthorized Coverage',
            'start_date' => now()->addWeek(),
            'end_date' => now()->addWeek()->addHour(),
            'visibility' => 'internal',
        ])
        ->assertForbidden();

    expect(Event::query()->where('name', 'Unauthorized Coverage')->exists())->toBeFalse();
});

it('shows only events restricted to the managed department', function () {
    $departmentEvent = Event::factory()->create([
        'name' => 'Operations Coverage',
        'created_by' => $this->head->id,
    ]);
    $otherEvent = Event::factory()->create(['name' => 'Registration Coverage']);
    $otherDepartment = Department::factory()->create();
    $departmentEvent->requiredDepartments()->attach($this->department);
    $otherEvent->requiredDepartments()->attach($otherDepartment);

    $this->actingAs($this->head)
        ->get(route('departments.manage', $this->department))
        ->assertOk()
        ->assertSee('Operations Coverage')
        ->assertDontSee('Registration Coverage');
});

it('allows roster owners and collaborators to manage shifts but denies unrelated users', function () {
    $collaborator = User::factory()->create(['onboarded_at' => now()]);
    $unrelatedUser = User::factory()->create(['onboarded_at' => now()]);
    $event = Event::factory()->create(['created_by' => $this->head->id]);
    $event->editors()->attach($collaborator);

    $this->actingAs($this->head)
        ->get(route('admin.events.shifts.index', $event))
        ->assertOk();

    $this->actingAs($collaborator)
        ->get(route('admin.events.shifts.index', $event))
        ->assertOk();

    $this->actingAs($unrelatedUser)
        ->get(route('admin.events.shifts.index', $event))
        ->assertForbidden();
});

it('preserves global event management access', function () {
    $eventManager = User::factory()->create([
        'onboarded_at' => now(),
        'permissions' => ['Manage Volunteer Events'],
    ]);
    $event = Event::factory()->create();

    $this->actingAs($eventManager)
        ->get(route('admin.events.shifts.index', $event))
        ->assertOk();
});

it('limits quick rosters to internal or draft visibility', function () {
    $this->actingAs($this->head)
        ->post(route('departments.staffing-rosters.store', $this->department), [
            'name' => 'Public Coverage',
            'start_date' => now()->addWeek(),
            'end_date' => now()->addWeek()->addHour(),
            'visibility' => 'public',
        ])
        ->assertSessionHasErrors('visibility');

    expect(Event::query()->where('name', 'Public Coverage')->exists())->toBeFalse();
});

it('exports a filtered department staff list without private fields and records an audit', function () {
    $includedMember = User::factory()->create([
        'name' => 'Included Volunteer',
        'email' => 'included@example.com',
        'active' => true,
        'notes' => 'Private personnel note',
        'accessibility_needs' => ['Limited standing/walking'],
    ]);
    $excludedMember = User::factory()->create([
        'name' => 'Excluded Volunteer',
        'email' => 'excluded@example.com',
        'active' => false,
    ]);
    $this->department->users()->attach([$includedMember->id, $excludedMember->id]);

    $response = $this->actingAs($this->head)
        ->get(route('departments.staff-export', [
            'department' => $this->department,
            'status' => 'active',
        ]));

    $response->assertOk()
        ->assertDownload('operations-staff.csv');

    $csv = $response->streamedContent();

    expect($csv)
        ->toContain('Included Volunteer')
        ->toContain('included@example.com')
        ->not->toContain('Excluded Volunteer')
        ->not->toContain('Private personnel note')
        ->not->toContain('Limited standing/walking');

    expect(AuditLog::query()
        ->where('action', 'exported')
        ->where('auditable_type', Department::class)
        ->where('auditable_id', $this->department->id)
        ->where('user_id', $this->head->id)
        ->exists())->toBeTrue();
});

it('prevents non-heads from exporting a department staff list', function () {
    $user = User::factory()->create([
        'admin' => false,
        'onboarded_at' => now(),
    ]);

    $this->actingAs($user)
        ->get(route('departments.staff-export', $this->department))
        ->assertForbidden();
});

it('shows both department and total current-period hours for each member', function () {
    $ledger = FiscalLedger::factory()->create([
        'start_date' => now()->subMonth(),
        'end_date' => now()->addMonth(),
    ]);
    $pastLedger = FiscalLedger::factory()->create([
        'start_date' => now()->subYears(2),
        'end_date' => now()->subYear(),
    ]);
    $otherDepartment = Department::factory()->create(['name' => 'Registration']);
    $member = User::factory()->create(['name' => 'Multi Department Volunteer']);
    $this->department->users()->attach($member);

    $logHours = fn (?int $departmentId, float $hours, int $ledgerId) => VolunteerHours::query()->create([
        'user_id' => $member->id,
        'volunteer_date' => now()->subDay(),
        'primary_dept_id' => $departmentId,
        'hours' => $hours,
        'description' => 'Work',
        'fiscal_ledger_id' => $ledgerId,
    ]);

    $logHours($this->department->id, 3, $ledger->id);
    $logHours($otherDepartment->id, 5, $ledger->id);
    $logHours(null, 1.5, $ledger->id);
    $logHours($this->department->id, 20, $pastLedger->id);

    $this->actingAs($this->head)
        ->get(route('departments.manage', $this->department))
        ->assertOk()
        ->assertSee('Dept hours (current)')
        ->assertSee('Total hours (current)')
        ->assertViewHas('members', function ($members) use ($member): bool {
            $row = $members->firstWhere('id', $member->id);

            return (float) $row->current_period_hours === 3.0
                && (float) $row->current_period_total_hours === 9.5;
        });

    $csv = $this->actingAs($this->head)
        ->get(route('departments.staff-export', $this->department))
        ->assertOk()
        ->streamedContent();

    expect($csv)
        ->toContain('Current Period Department Hours')
        ->toContain('Current Period Total Hours');
});
