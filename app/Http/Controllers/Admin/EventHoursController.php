<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\CreditEventHoursRequest;
use App\Models\AuditLog;
use App\Models\Event;
use Illuminate\Http\RedirectResponse;
use Illuminate\View\View;

class EventHoursController extends Controller
{
    /**
     * List every shift signup for the event with its hour-credit status so
     * managers can review and approve hours (used when auto-credit is off).
     */
    public function index(Event $event): View
    {
        $shifts = $event->shifts()
            ->with(['users' => fn ($query) => $query->orderBy('name')])
            ->orderBy('start_time')
            ->get();

        $signups = $shifts->flatMap(fn ($shift) => $shift->users);

        $stats = [
            'total' => $signups->count(),
            'credited' => $signups->whereNotNull('pivot.hours_logged_at')->count(),
            'no_show' => $signups->where('pivot.no_show', true)->count(),
            'pending' => $shifts->filter->hasEnded()->sum(
                fn ($shift) => $shift->users->filter(
                    fn ($user) => ! $user->pivot->no_show && ! $user->pivot->hours_logged_at
                )->count()
            ),
        ];

        return view('admin.events.hours', compact('event', 'shifts', 'stats'));
    }

    /**
     * Credit hours for the selected shift signups. Signups that are no-shows,
     * already credited, belong to an unfinished shift, or don't belong to this
     * event are skipped.
     */
    public function credit(CreditEventHoursRequest $request, Event $event): RedirectResponse
    {
        $requested = collect($request->selectedSignups());

        $shifts = $event->shifts()
            ->whereIn('id', $requested->pluck('shift_id')->unique())
            ->with('users')
            ->get()
            ->keyBy('id');

        $creditedCount = 0;
        $creditedHours = 0.0;
        $skippedCount = 0;

        foreach ($requested as $signup) {
            $shift = $shifts->get($signup['shift_id']);
            $user = $shift?->users->firstWhere('id', $signup['user_id']);

            if (! $shift || ! $user || ! $shift->hasEnded()) {
                $skippedCount++;

                continue;
            }

            $volunteerHours = $shift->creditHoursFor($user, 'Manually approved by '.auth()->user()->name);

            if (! $volunteerHours) {
                $skippedCount++;

                continue;
            }

            $creditedCount++;
            $creditedHours += $volunteerHours->hours;

            AuditLog::create([
                'action' => 'shift_volunteer_hours_credited',
                'auditable_type' => Event::class,
                'auditable_id' => $event->id,
                'comment' => "Credited {$volunteerHours->hours} hours to {$user->name} for {$shift->name} (ID: {$shift->id}) by ".auth()->user()->name,
                'user_id' => auth()->id(),
            ]);
        }

        if ($creditedCount === 0) {
            return back()->with('error', [
                'message' => 'No hours were credited. The selected volunteers were already credited, marked as no-shows, or their shifts have not ended yet.',
            ]);
        }

        $message = "Credited {$creditedHours} hours across {$creditedCount} signup".($creditedCount === 1 ? '' : 's').'.';

        if ($skippedCount > 0) {
            $message .= " {$skippedCount} skipped (already credited, no-show, or shift not yet ended).";
        }

        return back()->with('success', ['message' => $message]);
    }
}
