<?php

namespace App\Console\Commands;

use App\Models\Event;
use Carbon\Carbon;
use Illuminate\Console\Command;

class LogShiftVolunteerHours extends Command
{
    /**
     * The name and signature of the console command.
     *
     * @var string
     */
    protected $signature = 'volunteer:log-shift-hours';

    /**
     * The console command description.
     *
     * @var string
     */
    protected $description = 'Automatically log volunteer hours for completed shifts the day after an event';

    /**
     * Execute the console command.
     */
    public function handle()
    {
        $yesterday = Carbon::yesterday()->toDateString();

        // Fetch events that ended yesterday
        $events = Event::whereDate('end_date', $yesterday)->get();

        foreach ($events as $event) {
            $this->line('└── Event: '.$event->name);
            if ($event->auto_credit_hours) {
                foreach ($event->shifts as $shift) {
                    $this->line('  └── Shift: '.$shift->name);
                    foreach ($shift->users as $user) {
                        $pivot = $user->pivot; // Access pivot data

                        if ($pivot->no_show) {
                            $this->line('    └── User: '.$user->name.' (No Show, Skipping)');

                            continue;
                        }

                        if ($pivot->hours_logged_at) {
                            $this->line('    └── User: '.$user->name.' (Already logged, Skipping)');

                            continue; // already logged for this user/shift
                        }

                        $this->line('    └── User: '.$user->name.' - Logging hours...');

                        $shift->creditHoursFor($user);
                    }
                }
            } else {
                $this->line('  Auto-credit disabled for this event. Skipping...');
            }
        }

        $this->info("Volunteer hours logged for shifts completed on $yesterday.");
    }
}
