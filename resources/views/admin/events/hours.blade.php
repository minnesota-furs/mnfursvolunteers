<x-app-layout>
    @section('title', 'Approve Hours for ' . $event->name)
    <x-slot name="header">
        Approve Volunteer Hours for {{ $event->name }}
    </x-slot>

    <x-slot name="actions">
        <a href="{{ route('admin.events.index') }}"
            class="block rounded-md px-3 py-2 text-center text-sm font-semibold text-white hover:bg-white/10 focus-visible:outline focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-indigo-600">
            Back to All Events
        </a>
        <a href="{{ route('admin.events.shifts.index', $event) }}"
            class="block rounded-md bg-white px-3 py-2 text-center text-sm font-semibold text-brand-green shadow-md hover:bg-gray-100 focus-visible:outline focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-indigo-600">
            <x-heroicon-s-clock class="w-4 inline"/> Manage Shifts
        </a>
    </x-slot>

    @php
        $pendingKeys = $shifts->filter->hasEnded()->flatMap(fn ($shift) => $shift->users
            ->filter(fn ($user) => ! $user->pivot->no_show && ! $user->pivot->hours_logged_at)
            ->map(fn ($user) => $shift->id . ':' . $user->id))->values();
    @endphp

    <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8"
        x-data="{
            pending: @js($pendingKeys),
            selected: [],
            toggleAll(checked) { this.selected = checked ? [...this.pending] : []; },
            toggleGroup(keys, checked) {
                this.selected = checked
                    ? [...new Set([...this.selected, ...keys])]
                    : this.selected.filter(k => !keys.includes(k));
            },
            groupChecked(keys) { return keys.length > 0 && keys.every(k => this.selected.includes(k)); },
            updating: null,
            async toggleNoShow(url, key, name, noShow) {
                if (!confirm(noShow ? `Mark ${name} as a no-show?` : `Undo no-show for ${name}?`)) return;
                this.updating = key;
                try {
                    const response = await fetch(url, {
                        method: 'PATCH',
                        headers: {
                            'Content-Type': 'application/json',
                            'Accept': 'application/json',
                            'X-CSRF-TOKEN': document.querySelector('meta[name=csrf-token]').content,
                        },
                        body: JSON.stringify({ no_show: noShow ? 1 : 0 }),
                    });
                    const data = await response.json();
                    if (!response.ok || !data.success) throw new Error(data.message || 'Failed to update no-show status.');
                    window.location.reload();
                } catch (error) {
                    alert(error.message);
                    this.updating = null;
                }
            },
        }">

        @if ($event->auto_credit_hours)
            <div class="mb-4 rounded-md bg-blue-50 dark:bg-blue-900/30 p-4 text-sm text-blue-800 dark:text-blue-200 flex gap-2">
                <x-heroicon-m-information-circle class="w-5 h-5 shrink-0"/>
                <p>Automatic crediting is <strong>enabled</strong> for this event, so hours are credited the day after it ends. You can still approve them early here.</p>
            </div>
        @else
            <div class="mb-4 rounded-md bg-yellow-50 dark:bg-yellow-900/30 p-4 text-sm text-yellow-800 dark:text-yellow-200 flex gap-2">
                <x-heroicon-m-exclamation-triangle class="w-5 h-5 shrink-0"/>
                <p>Automatic crediting is <strong>disabled</strong> for this event. Volunteers won't receive hours until you approve them below.</p>
            </div>
        @endif

        <dl class="grid grid-cols-2 sm:grid-cols-4 gap-4 mb-6">
            @foreach ([
                ['label' => 'Total Signups', 'value' => $stats['total'], 'class' => 'text-gray-900 dark:text-gray-100'],
                ['label' => 'Awaiting Approval', 'value' => $stats['pending'], 'class' => 'text-yellow-600 dark:text-yellow-400'],
                ['label' => 'Credited', 'value' => $stats['credited'], 'class' => 'text-green-600 dark:text-green-400'],
                ['label' => 'No-Shows', 'value' => $stats['no_show'], 'class' => 'text-red-600 dark:text-red-400'],
            ] as $stat)
                <div class="rounded-lg bg-white dark:bg-gray-800 shadow px-4 py-3">
                    <dt class="text-xs font-medium text-gray-500 dark:text-gray-400">{{ $stat['label'] }}</dt>
                    <dd class="mt-1 text-2xl font-semibold {{ $stat['class'] }}">{{ $stat['value'] }}</dd>
                </div>
            @endforeach
        </dl>

        <form method="POST" action="{{ route('admin.events.hours.credit', $event) }}"
            x-on:submit="if (!confirm(`Credit hours for ${selected.length} selected signup(s)?`)) $event.preventDefault()">
            @csrf

            <div class="sticky top-0 z-10 mb-4 flex flex-wrap items-center justify-between gap-3 rounded-lg bg-white dark:bg-gray-800 shadow px-4 py-3">
                <label class="flex items-center gap-2 text-sm text-gray-700 dark:text-gray-200">
                    <input type="checkbox"
                        class="rounded border-gray-300 dark:border-gray-600 text-indigo-600 focus:ring-indigo-500"
                        :checked="pending.length > 0 && selected.length === pending.length"
                        :disabled="pending.length === 0"
                        x-on:change="toggleAll($event.target.checked)">
                    Select all awaiting approval (<span x-text="pending.length"></span>)
                </label>
                <button type="submit" :disabled="selected.length === 0"
                    class="inline-flex items-center gap-1 rounded-md bg-brand-green px-3 py-2 text-sm font-semibold text-white shadow-sm hover:bg-brand-green/90 disabled:opacity-40 disabled:cursor-not-allowed">
                    <x-heroicon-m-check-badge class="w-4 h-4"/>
                    Approve &amp; Credit <span x-text="selected.length"></span> Selected
                </button>
            </div>

            <x-form-validation for="signups" />

            <div class="flex flex-col gap-6">
                @forelse ($shifts as $shift)
                    @php
                        $shiftPendingKeys = $shift->hasEnded()
                            ? $shift->users
                                ->filter(fn ($user) => ! $user->pivot->no_show && ! $user->pivot->hours_logged_at)
                                ->map(fn ($user) => $shift->id . ':' . $user->id)->values()
                            : collect();
                        $shiftHours = round($shift->start_time->diffInMinutes($shift->end_time) / 60, 2) * ($shift->double_hours ? 2 : 1);
                    @endphp
                    <div class="rounded-lg bg-white dark:bg-gray-800 shadow">
                        <div class="flex flex-wrap items-center justify-between gap-2 border-b border-gray-200 dark:border-gray-700 px-4 py-3">
                            <div class="flex items-center gap-3">
                                <input type="checkbox"
                                    class="rounded border-gray-300 dark:border-gray-600 text-indigo-600 focus:ring-indigo-500 disabled:opacity-30"
                                    title="Select all awaiting approval in this shift"
                                    @disabled($shiftPendingKeys->isEmpty())
                                    :checked="groupChecked(@js($shiftPendingKeys))"
                                    x-on:change="toggleGroup(@js($shiftPendingKeys), $event.target.checked)">
                                <div>
                                    <h3 class="text-sm font-semibold text-gray-900 dark:text-gray-100">{{ $shift->name }}</h3>
                                    <p class="text-xs text-gray-500 dark:text-gray-400">
                                        {{ $shift->start_time->format('D M j, g:ia') }} – {{ $shift->end_time->format('g:ia') }}
                                        · {{ $shiftHours }} hrs
                                        @if ($shift->double_hours)
                                            <span class="ml-1 rounded bg-purple-100 dark:bg-purple-900/40 px-1.5 py-0.5 text-purple-700 dark:text-purple-300">Double hours</span>
                                        @endif
                                    </p>
                                </div>
                            </div>
                            @unless ($shift->hasEnded())
                                <span class="text-xs text-gray-500 dark:text-gray-400 italic">Shift hasn't ended yet</span>
                            @endunless
                        </div>

                        <ul class="divide-y divide-gray-100 dark:divide-gray-700">
                            @forelse ($shift->users as $user)
                                @php
                                    $key = $shift->id . ':' . $user->id;
                                    $isPending = $shiftPendingKeys->contains($key);
                                @endphp
                                <li class="flex items-center justify-between gap-3 px-4 py-2 text-sm {{ $isPending ? '' : 'opacity-75' }}">
                                    <label class="flex items-center gap-3 {{ $isPending ? 'cursor-pointer' : '' }}">
                                        <input type="checkbox" name="signups[]" value="{{ $key }}"
                                            class="rounded border-gray-300 dark:border-gray-600 text-indigo-600 focus:ring-indigo-500 disabled:opacity-30"
                                            x-model="selected"
                                            @disabled(! $isPending)>
                                        <span class="text-gray-900 dark:text-gray-100 {{ $user->pivot->no_show ? 'line-through' : '' }}">{{ $user->name }}</span>
                                    </label>
                                    <div class="flex items-center gap-3">
                                        @if ($user->pivot->hours_logged_at)
                                            <span class="inline-flex items-center gap-1 rounded-full bg-green-100 dark:bg-green-900/40 px-2 py-0.5 text-xs font-medium text-green-700 dark:text-green-300" title="Credited {{ $user->pivot->hours_logged_at }}">
                                                <x-heroicon-m-check-badge class="w-3.5 h-3.5"/> Credited
                                            </span>
                                        @elseif ($user->pivot->no_show)
                                            <span class="inline-flex items-center rounded-full bg-red-100 dark:bg-red-900/40 px-2 py-0.5 text-xs font-medium text-red-700 dark:text-red-300">No-show</span>
                                        @elseif ($isPending)
                                            <span class="inline-flex items-center rounded-full bg-yellow-100 dark:bg-yellow-900/40 px-2 py-0.5 text-xs font-medium text-yellow-700 dark:text-yellow-300">Awaiting approval</span>
                                        @else
                                            <span class="inline-flex items-center rounded-full bg-gray-100 dark:bg-gray-700 px-2 py-0.5 text-xs font-medium text-gray-600 dark:text-gray-300">Upcoming</span>
                                        @endif
                                        <div class="relative" x-data="{ menuOpen: false }" x-on:click.outside="menuOpen = false" x-on:keydown.escape.window="menuOpen = false">
                                            <button type="button"
                                                class="rounded p-1 text-gray-500 hover:bg-gray-100 hover:text-gray-700 dark:text-gray-400 dark:hover:bg-gray-700 dark:hover:text-gray-200 disabled:opacity-50"
                                                title="More actions" aria-haspopup="true" :aria-expanded="menuOpen"
                                                :disabled="updating === @js($key)"
                                                x-on:click="menuOpen = !menuOpen">
                                                <x-heroicon-m-ellipsis-horizontal class="w-5 h-5"/>
                                                <span class="sr-only">More actions for {{ $user->name }}</span>
                                            </button>
                                            <div x-cloak x-show="menuOpen" x-transition.origin.top.right
                                                class="absolute right-0 z-20 mt-1 w-44 rounded-md bg-white dark:bg-gray-800 py-1 shadow-lg ring-1 ring-black ring-opacity-5"
                                                role="menu">
                                                <a href="{{ route('users.show', $user->id) }}" role="menuitem"
                                                    class="flex items-center gap-2 px-4 py-2 text-sm text-gray-700 dark:text-gray-200 hover:bg-gray-50 dark:hover:bg-gray-700">
                                                    <x-heroicon-o-user class="w-4 h-4"/> View Volunteer
                                                </a>
                                                @unless ($user->pivot->hours_logged_at)
                                                    <button type="button" role="menuitem"
                                                        class="flex w-full items-center gap-2 px-4 py-2 text-left text-sm hover:bg-gray-50 dark:hover:bg-gray-700 {{ $user->pivot->no_show ? 'text-gray-700 dark:text-gray-200' : 'text-red-600 dark:text-red-400' }}"
                                                        x-on:click="menuOpen = false; toggleNoShow(@js(route('admin.events.shifts.no-show', [$event, $shift, $user])), @js($key), @js($user->name), @js(! $user->pivot->no_show))">
                                                        @if ($user->pivot->no_show)
                                                            <x-heroicon-o-arrow-uturn-left class="w-4 h-4"/> Undo No Show
                                                        @else
                                                            <x-heroicon-o-user-minus class="w-4 h-4"/> Mark No Show
                                                        @endif
                                                    </button>
                                                @endunless
                                            </div>
                                        </div>
                                    </div>
                                </li>
                            @empty
                                <li class="px-4 py-3 text-xs text-gray-400 italic">No volunteers signed up.</li>
                            @endforelse
                        </ul>
                    </div>
                @empty
                    <div class="rounded-lg bg-white dark:bg-gray-800 shadow px-4 py-8 text-center text-sm text-gray-500 dark:text-gray-400">
                        This event has no shifts yet.
                    </div>
                @endforelse
            </div>
        </form>
    </div>
</x-app-layout>
