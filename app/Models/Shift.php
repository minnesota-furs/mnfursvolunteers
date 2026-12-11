<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;

class Shift extends Model
{
    use HasFactory;

    protected $fillable = [
        'event_id',
        'name',
        'description',
        'start_time',
        'end_time',
        'double_hours',
        'max_volunteers',
        'original_shift_id',
        'duplicate_series_id',
        'duplicate_sequence',
        'accessibility_conflicts',
    ];

    protected $casts = [
        'start_time' => 'datetime',
        'end_time' => 'datetime',
        'accessibility_conflicts' => 'array',
    ];

    public function event()
    {
        return $this->belongsTo(Event::class);
    }

    public function users()
    {
        return $this->belongsToMany(User::class, 'shift_signups')
            ->withPivot(['hours_logged_at', 'no_show', 'no_show_marked_at'])
            ->withTimestamps();

        return $this->belongsToMany(User::class, 'shift_signups')->withTimestamps();
    }

    public function hasEnded(): bool
    {
        return $this->end_time->isPast();
    }

    /**
     * Credit volunteer hours to a user signed up for this shift and stamp the
     * signup as logged. Returns null when the user isn't signed up, was a
     * no-show, or has already been credited for this shift.
     */
    public function creditHoursFor(User $user, string $source = 'Auto-logged'): ?VolunteerHours
    {
        $signup = $this->users()->where('user_id', $user->id)->first();

        if (! $signup || $signup->pivot->no_show || $signup->pivot->hours_logged_at) {
            return null;
        }

        $this->loadMissing('event');

        $hours = round($this->start_time->diffInMinutes($this->end_time) / 60, 2);
        $prefix = '[VOL]';
        $notes = "{$source} from shift participation. (Shift ID {$this->id} on event ID {$this->event->id})";

        if ($this->double_hours) {
            $hours *= 2;
            $prefix = '[VOL][DBL]';
            $notes .= ' with double hours';
        }

        $fiscalLedger = FiscalLedger::where('start_date', '<=', $this->start_time)
            ->where('end_date', '>=', $this->start_time)
            ->first()
            ?? FiscalLedger::where('start_date', '<=', now())
                ->where('end_date', '>=', now())
                ->first();

        $volunteerHours = VolunteerHours::create([
            'user_id' => $user->id,
            'hours' => $hours,
            'volunteer_date' => $this->start_time->toDateString(),
            'description' => "{$prefix} Volunteered {$this->name} for {$this->event->name}",
            'notes' => $notes,
            'primary_dept_id' => null,
            'fiscal_ledger_id' => $fiscalLedger?->id,
        ]);

        $this->users()->updateExistingPivot($user->id, [
            'hours_logged_at' => now(),
        ]);

        return $volunteerHours;
    }

    public function durationInHours(): float
    {
        return $this->end_time->floatDiffInHours($this->start_time);
    }

    public function tags(): BelongsToMany
    {
        return $this->belongsToMany(Tag::class)->withTimestamps();
    }

    public function categories(): BelongsToMany
    {
        return $this->belongsToMany(EventCategory::class)->withTimestamps();
    }
}
