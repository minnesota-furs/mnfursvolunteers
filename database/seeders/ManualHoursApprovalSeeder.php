<?php

namespace Database\Seeders;

use App\Models\Event;
use App\Models\FiscalLedger;
use App\Models\Shift;
use App\Models\User;
use Illuminate\Database\Seeder;

/**
 * Seeds an in-progress event with auto-credit disabled and a mix of
 * pending, credited, no-show and upcoming signups for exercising the
 * "Approve Hours" admin screen.
 */
class ManualHoursApprovalSeeder extends Seeder
{
    public const EVENT_NAME = 'Manual Hours Approval Demo';

    public function run(): void
    {
        if (Event::where('name', self::EVENT_NAME)->exists()) {
            $this->command?->warn('"'.self::EVENT_NAME.'" already exists; skipping.');

            return;
        }

        FiscalLedger::firstOrCreate(
            ['name' => 'Fiscal Year '.now()->year],
            ['start_date' => now()->startOfYear(), 'end_date' => now()->endOfYear()],
        );

        $creator = User::where('admin', true)->first();

        $event = Event::factory()->create([
            'name' => self::EVENT_NAME,
            'description' => 'Seeded event for testing manual hour approval.',
            'start_date' => now()->subDays(2)->startOfDay(),
            'end_date' => now()->addDay()->endOfDay(),
            'auto_credit_hours' => false,
            'visibility' => 'internal',
            'created_by' => $creator?->id,
        ]);

        $volunteers = User::factory()->count(14)->create();

        $shifts = collect([
            ['name' => 'Setup Crew', 'day' => -2, 'start' => 8, 'length' => 4, 'double' => false],
            ['name' => 'Registration', 'day' => -2, 'start' => 12, 'length' => 3, 'double' => false],
            ['name' => 'Overnight Security', 'day' => -1, 'start' => 0, 'length' => 6, 'double' => true],
            ['name' => 'Info Booth', 'day' => -1, 'start' => 10, 'length' => 2.5, 'double' => false],
            ['name' => 'Teardown Crew', 'day' => 1, 'start' => 14, 'length' => 3, 'double' => false],
        ])->map(function (array $definition) use ($event): Shift {
            $start = now()->addDays($definition['day'])->startOfDay()->addHours($definition['start']);

            return Shift::factory()->create([
                'event_id' => $event->id,
                'name' => $definition['name'],
                'start_time' => $start,
                'end_time' => $start->copy()->addMinutes((int) ($definition['length'] * 60)),
                'double_hours' => $definition['double'],
                'max_volunteers' => 6,
            ]);
        });

        foreach ($shifts as $shift) {
            $shift->users()->attach($volunteers->random(rand(3, 5))->pluck('id'));
        }

        $setupCrew = $shifts->firstWhere('name', 'Setup Crew');
        $setupVolunteers = $setupCrew->users()->get();
        $setupCrew->creditHoursFor($setupVolunteers->first(), 'Seeded');
        $setupCrew->users()->updateExistingPivot($setupVolunteers->last()->id, [
            'no_show' => true,
            'no_show_marked_at' => now(),
        ]);

        $this->command?->info('Seeded "'.self::EVENT_NAME.'" (event ID '.$event->id.').');
    }
}
