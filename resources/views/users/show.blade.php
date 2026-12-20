<x-app-layout>
    @auth
        @php
            $canViewSensitiveInfo = Auth::user()->can('manage-users') || Auth::id() === $user->id;
        @endphp
        @section('title', 'Users - View ' . $user->name)
        <x-slot name="header">
            {{ __('Volunteer: ') }}{{ $user->name }}
        </x-slot>

        <x-slot name="actions">
            {{-- <button type="button"
                class="block rounded-md bg-white px-3 py-2 text-center text-sm font-semibold text-brand-green shadow-md hover:bg-gray-100 focus-visible:outline focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-indigo-600">
                Log Hours
            </button> --}}
            @can('manage-users')
            <a href="{{ route('users.edit', $user->id) }}"
                class="block rounded-md bg-white dark:bg-gray-800 px-3 py-2 text-center text-sm font-semibold text-brand-green dark:text-gray-200 shadow-md hover:bg-gray-100 dark:hover:bg-gray-700 focus-visible:outline focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-indigo-600">
                Edit
            </a>
            <a href="{{ route('users.timeline', $user->id) }}"
                class="block rounded-md bg-white dark:bg-gray-800 px-3 py-2 text-center text-sm font-semibold text-brand-green dark:text-gray-200 shadow-md hover:bg-gray-100 dark:hover:bg-gray-700 focus-visible:outline focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-indigo-600">
                <x-heroicon-s-list-bullet class="w-4 inline"/> Activity Timeline
            </a>
            @endcan

            @if(Auth::user()->can('manage-users') || Auth::id() === $user->id)
            <x-tailwind-dropdown label="More" id=1>
                <div class="py-1" role="none">
                    @can('manage-users')
                    <x-tailwind-dropdown-item href="{{ route('users.communications', $user->id) }}" title="Communication History"><x-heroicon-o-envelope class="w-4 inline"/> Communication History</x-tailwind-dropdown-item>
                    @endcan
                    @if(Auth::user()->can('manage-users') || Auth::id() === $user->id)
                    <x-tailwind-dropdown-item href="{{ route('users.notes.index', $user->id) }}" title="Notes"><x-heroicon-o-pencil-square class="w-4 inline"/> Notes</x-tailwind-dropdown-item>
                    @endif
                    @feature('recognition')
                    @if(Auth::user()->hasPermission('manage-recognition'))
                    <x-tailwind-dropdown-item href="{{ route('admin.recognitions.index', ['user_id' => $user->id]) }}" title="Manage Recognition"><x-heroicon-o-star class="w-4 inline"/> Manage Recognition</x-tailwind-dropdown-item>
                    @endif
                    @endfeature
                    @if (Auth::user()->isAdmin())
                    <x-tailwind-dropdown-item href="{{ route('users.permissions.edit', $user->id) }}" title="App Permissions"><x-heroicon-o-shield-check class="w-4 inline"/> App Permissions</x-tailwind-dropdown-item>
                    @endif
                    @if(Auth::id() !== $user->id)
                    @can('manage-users')
                    <div class="py-1" role="none">
                        <form method="POST" action="{{ route('users.reset-password', $user->id) }}" onsubmit="return confirm('Reset password for {{ addslashes($user->name) }}? You will be shown the new password.')">
                            @csrf
                            <button type="submit" class="w-full text-left block px-4 py-2 text-sm text-red-700 dark:text-red-400 hover:bg-red-50 dark:hover:bg-gray-700">
                                <x-heroicon-o-key class="w-4 inline"/> Reset Password
                            </button>
                        </form>
                    </div>
                    @endcan
                    @endif
                </div>
                {{-- <div class="py-1" role="none">
                    <x-tailwind-dropdown-item title="Delete" href="#" class="hover:bg-red-50 text-red-900" />
                </div> --}}
            </x-tailwind-dropdown>
            @endif
        </x-slot>

        @if(session('password_reset'))
        <div class="max-w-7xl mx-auto sm:px-6 lg:px-8 mt-4" x-data="{ show: true }" x-show="show">
            <div class="rounded-lg border border-yellow-400 bg-yellow-50 dark:bg-yellow-900/20 dark:border-yellow-600 p-5">
                <div class="flex items-start justify-between gap-4">
                    <div class="flex items-start gap-3">
                        <x-heroicon-o-key class="w-6 h-6 text-yellow-600 dark:text-yellow-400 flex-shrink-0 mt-0.5"/>
                        <div>
                            <p class="font-semibold text-yellow-800 dark:text-yellow-300">Password Reset — Save this now!</p>
                            <p class="text-sm text-yellow-700 dark:text-yellow-400 mt-1">
                                The password for <strong>{{ session('password_reset')['user_name'] }}</strong> has been reset. This password will <strong>not</strong> be shown again.
                            </p>
                            <div class="mt-3 flex items-center gap-3">
                                <code id="reset-pw" class="inline-block rounded bg-yellow-100 dark:bg-yellow-800 border border-yellow-300 dark:border-yellow-600 px-3 py-1.5 text-base font-mono text-yellow-900 dark:text-yellow-100 select-all">
                                    {{ session('password_reset')['password'] }}
                                </code>
                                <button type="button" onclick="copyResetPassword()" class="text-sm font-medium text-yellow-700 dark:text-yellow-300 underline hover:text-yellow-900 dark:hover:text-yellow-100">
                                    Copy
                                </button>
                                <span id="copy-confirm" class="hidden text-sm text-green-600 dark:text-green-400">Copied!</span>
                            </div>
                        </div>
                    </div>
                    <button type="button" @click="show = false" class="text-yellow-500 hover:text-yellow-700 dark:text-yellow-400 dark:hover:text-yellow-200 flex-shrink-0">
                        <x-heroicon-o-x-mark class="w-5 h-5"/>
                    </button>
                </div>
            </div>
        </div>
        <script>
        function copyResetPassword() {
            const pw = document.getElementById('reset-pw').textContent.trim();
            navigator.clipboard.writeText(pw).then(() => {
                const el = document.getElementById('copy-confirm');
                el.classList.remove('hidden');
                setTimeout(() => el.classList.add('hidden'), 2000);
            });
        }
        </script>
        @endif

        <div class="py-4">
            <div class="max-w-7xl mx-auto sm:px-6 lg:px-8">
                <div class="grid grid-cols-1 lg:grid-cols-2 gap-6">
                        {{-- User Information Section --}}
                        <div class="bg-white dark:bg-gray-800 rounded-lg shadow-sm border border-gray-200 dark:border-gray-700 p-6">
                            <div class="px-4 sm:px-0">
                                <h3 class="text-base font-semibold leading-7 text-gray-900 dark:text-white">Volunteer / User
                                    Information</h3>
                            </div>
                            <div class="mt-6 border-t border-gray-100 dark:border-gray-700">
                                <dl class="divide-y divide-gray-100 dark:divide-gray-700">
                                    <div class="px-4 py-6 sm:grid sm:grid-cols-3 sm:gap-4 sm:px-0">
                                        <dt class="text-sm font-medium leading-6 text-gray-900 dark:text-white">Name / Alias
                                        </dt>
                                        <dd
                                            class="mt-1 text-sm leading-6 text-gray-700 dark:text-gray-300 sm:col-span-2 sm:mt-0">
                                            {{ $user->name }}</dd>
                                    </div>
                                    @if (Auth::user()->isAdmin())
                                        <div class="px-4 py-6 sm:grid sm:grid-cols-3 sm:gap-4 sm:px-0">
                                            <dt class="text-sm font-medium leading-6 text-gray-900 dark:text-white">Legal
                                                First Name</dt>
                                            <dd
                                                class="mt-1 text-sm leading-6 text-gray-700 dark:text-gray-300 sm:col-span-2 sm:mt-0">
                                                {{ $user->first_name ?? '-' }}</dd>
                                        </div>
                                        <div class="px-4 py-6 sm:grid sm:grid-cols-3 sm:gap-4 sm:px-0">
                                            <dt class="text-sm font-medium leading-6 text-gray-900 dark:text-white">Legal
                                                Last Name</dt>
                                            <dd
                                                class="mt-1 text-sm leading-6 text-gray-700 dark:text-gray-300 sm:col-span-2 sm:mt-0">
                                                {{ $user->last_name ?? '-' }}</dd>
                                        </div>
                                    @endif
                                    @if($user->pronouns)
                                        <div class="px-4 py-6 sm:grid sm:grid-cols-3 sm:gap-4 sm:px-0">
                                            <dt class="text-sm font-medium leading-6 text-gray-900 dark:text-white">Pronouns</dt>
                                            <dd
                                                class="mt-1 text-sm leading-6 text-gray-700 dark:text-gray-300 sm:col-span-2 sm:mt-0">
                                                {{ $user->pronouns }}</dd>
                                        </div>
                                    @endif
                                    <div class="px-4 py-6 sm:grid sm:grid-cols-3 sm:gap-4 sm:px-0">
                                        <dt class="text-sm font-medium leading-6 text-gray-900 dark:text-white">Email
                                            address</dt>
                                        <dd
                                            class="mt-1 text-sm leading-6 text-gray-700 dark:text-gray-300 sm:col-span-2 sm:mt-0">
                                            @if (Auth::user()->canViewEmailOf($user))
                                                {{ $user->email }}
                                            @else
                                                ******
                                            @endif
                                        </dd>
                                    </div>
                                    <div class="px-4 py-6 sm:grid sm:grid-cols-3 sm:gap-4 sm:px-0">
                                        <dt class="text-sm font-medium leading-6 text-gray-900 dark:text-white">Status</dt>
                                        <dd
                                            class="mt-1 text-sm leading-6 text-gray-700 dark:text-gray-300 sm:col-span-2 sm:mt-0">
                                            @if ($user->active == true)
                                                <span
                                                    class="inline-flex items-center rounded-md bg-green-50 dark:bg-green-800 px-2 py-1 text-xs font-medium text-green-700 dark:text-green-100 ring-1 ring-inset ring-green-600/20">Active</span>
                                            @else
                                                <span
                                                    class="inline-flex items-center rounded-md bg-yellow-50 dark:bg-yellow-800 px-2 py-1 text-xs font-medium text-yellow-700 dark:text-yellow-100 ring-1 ring-inset ring-yellow-600/20">Inactive</span>
                                            @endif
                                            @if ($user->isAdmin() == true)
                                                <span
                                                    class="inline-flex items-center rounded-md bg-red-50 dark:bg-red-800 px-2 py-1 text-xs font-medium text-red-700 dark:text-red-100 ring-1 ring-inset ring-red-600/20">Admin</span>
                                            @endif
                                        </dd>
                                    </div>
                                    <div class="px-4 py-6 sm:grid sm:grid-cols-3 sm:gap-4 sm:px-0">
                                        <dt class="text-sm font-medium leading-6 text-gray-900 dark:text-white">User Comment</dt>
                                        @if ($user->hasNotes())
                                            <dd class="mt-1 text-sm leading-6 text-gray-700 dark:text-gray-300 sm:col-span-2 sm:mt-0">
                                                {{ $user->notes }}
                                            @else
                                            <dd
                                                class="mt-1 text-sm leading-6 text-gray-300 dark:text-gray-700 sm:col-span-2 sm:mt-0">
                                                No Notes recorded...
                                        @endif

                                        </dd>
                                    </div>
                                    @if (Auth::user()->isAdmin())
                                        <div class="px-4 py-6 sm:grid sm:grid-cols-3 sm:gap-4 sm:px-0">
                                            <dt class="text-sm font-medium leading-6 text-gray-900 dark:text-white">User Notes Count</dt>
                                            <dd class="mt-1 text-sm leading-6 text-gray-700 dark:text-gray-300 sm:col-span-2 sm:mt-0">
                                                <span class="font-medium">{{ $totalNotes }}</span> total note{{ $totalNotes !== 1 ? 's' : '' }}
                                                @if($writeupCount > 0)
                                                    <span class="text-red-600 dark:text-red-400">
                                                        (<span class="font-semibold">{{ $writeupCount }}</span> writeup{{ $writeupCount !== 1 ? 's' : '' }})
                                                    </span>
                                                @endif
                                            </dd>
                                        </div>
                                    @endif

                                    {{-- Custom Fields --}}
                                    @php
                                        $customFields = \App\Models\CustomField::active()->ordered()->get();
                                    @endphp
                                    @if($customFields->isNotEmpty())
                                        @foreach($customFields as $field)
                                            @php
                                                $customFieldValue = $user->customFieldValues->where('custom_field_id', $field->id)->first();
                                            @endphp
                                            @if($customFieldValue && $customFieldValue->value)
                                                <div class="px-4 py-6 sm:grid sm:grid-cols-3 sm:gap-4 sm:px-0">
                                                    <dt class="text-sm font-medium leading-6 text-gray-900 dark:text-white">
                                                        {{ $field->name }}
                                                    </dt>
                                                    <dd class="mt-1 text-sm leading-6 text-gray-700 dark:text-gray-300 sm:col-span-2 sm:mt-0">
                                                        @if($field->field_type === 'checkbox')
                                                            <div class="flex flex-wrap gap-2">
                                                                @foreach(explode(',', $customFieldValue->value) as $value)
                                                                    <span class="inline-flex items-center rounded-md bg-blue-50 dark:bg-blue-900 px-2 py-1 text-xs font-medium text-blue-700 dark:text-blue-100 ring-1 ring-inset ring-blue-600/20">
                                                                        {{ $value }}
                                                                    </span>
                                                                @endforeach
                                                            </div>
                                                        @elseif($field->field_type === 'date')
                                                            {{ \Carbon\Carbon::parse($customFieldValue->value)->format('F j, Y') }}
                                                        @elseif($field->field_type === 'textarea')
                                                            <div class="whitespace-pre-wrap">{{ $customFieldValue->value }}</div>
                                                        @elseif($field->field_type === 'telephone')
                                                            <a href="tel:{{ $customFieldValue->value }}" class="text-blue-600 dark:text-blue-400 hover:underline">{{ $customFieldValue->value }}</a>
                                                        @else
                                                            {{ $customFieldValue->value }}
                                                        @endif
                                                    </dd>
                                                </div>
                                            @endif
                                        @endforeach
                                    @endif
                                </dl>
                            </div>
                        </div>

                        {{-- Role Information Section --}}
                        <div class="bg-white dark:bg-gray-800 rounded-lg shadow-sm border border-gray-200 dark:border-gray-700 p-6">
                            <div class="px-4 sm:px-0">
                                <h3 class="text-base font-semibold leading-7 text-gray-900 dark:text-white">Role Information
                                </h3>
                            </div>
                            <div class="mt-6 border-t border-gray-100 dark:border-gray-700">
                                <dl class="divide-y divide-gray-100 dark:divide-gray-700">
                                    @if($canViewSensitiveInfo)
                                    <div class="px-4 py-6 sm:grid sm:grid-cols-3 sm:gap-4 sm:px-0">
                                        <dt class="text-sm font-medium leading-6 text-gray-900 dark:text-white">App
                                            Permissions</dt>
                                        <dd
                                            class="mt-1 text-sm leading-6 text-gray-700 dark:text-gray-300 sm:col-span-2 sm:mt-0">
                                            @if (!empty($user->permissions))
                                                <div class="flex flex-wrap gap-2">
                                                    @foreach ($user->permissions as $permissionLabel)
                                                        <span
                                                            class="inline-flex items-center rounded-md bg-yellow-50 dark:bg-yellow-800 px-2 py-1 text-xs font-medium text-yellow-700 dark:text-yellow-100 ring-1 ring-inset ring-yellow-600/20">
                                                            {{ $permissionLabel }}
                                                        </span>
                                                    @endforeach
                                                </div>
                                            @else
                                                <p class="text-gray-500 dark:text-gray-400 italic">This user has no permissions assigned.</p>
                                            @endif
                                        </dd>
                                    </div>
                                    <div class="px-4 py-6 sm:grid sm:grid-cols-3 sm:gap-4 sm:px-0">
                                        <dt class="text-sm font-medium leading-6 text-gray-900 dark:text-white">Vol Code</dt>
                                        <dd
                                            class="mt-1 text-sm leading-6 text-gray-700 dark:text-gray-300 sm:col-span-2 sm:mt-0">
                                            {{ $user->vol_code ?? '-' }}</dd>
                                    </div>
                                    @endif
                                    <div class="px-4 py-6 sm:grid sm:grid-cols-3 sm:gap-4 sm:px-0">
                                        <dt class="text-sm font-medium leading-6 text-gray-900 dark:text-white">Primary
                                            Sector</dt>
                                        <dd
                                            class="mt-1 text-sm leading-6 text-gray-700 dark:text-gray-300 sm:col-span-2 sm:mt-0">
                                            {{ $user->sector->name ?? '-' }}</dd>
                                    </div>

                                    <div class="px-4 py-6 sm:grid sm:grid-cols-3 sm:gap-4 sm:px-0">
                                        <dt class="text-sm font-medium leading-6 text-gray-900 dark:text-white">Departments
                                            ({{ $user->departments->count() }})</dt>
                                        <dd
                                            class="mt-1 text-sm leading-6 text-gray-700 dark:text-gray-300 sm:col-span-2 sm:mt-0">

                                            <ul role="list" class="divide-y divide-gray-200 dark:divide-gray-700">
                                                @forelse ($user->departments as $department)
                                                    <li
                                                        class="relative bg-white dark:bg-gray-800 px-1 py-1 focus-within:ring-2 focus-within:ring-inset focus-within:ring-indigo-600 hover:bg-gray-50 dark:hover:bg-gray-700">
                                                        <div class="flex justify-between space-x-3">
                                                            <div class="min-w-0 flex-1">
                                                                <a href="{{ route('departments.show', $department->id) }}"
                                                                    class="block focus:outline-none">
                                                                    <span class="absolute inset-0"
                                                                        aria-hidden="true"></span>
                                                                    <p class="truncate text-sm font-medium text-gray-900 dark:text-gray-100">
                                                                        {{ $department->name }}</p>
                                                                    <p class="truncate text-sm text-gray-500 dark:text-gray-400">
                                                                        {{ $department->sector->name }}</p>
                                                                </a>
                                                            </div>
                                                        </div>
                                                    </li>
                                                @empty
                                                    <li class="text-gray-500 dark:text-gray-400">No Departments Assigned</li>
                                                @endforelse
                                            </ul>
                                        </dd>
                                    </div>

                                    @if(app_setting('feature_user_tags', false) && $canViewSensitiveInfo)
                                        <div class="px-4 py-6 sm:grid sm:grid-cols-3 sm:gap-4 sm:px-0">
                                            <dt class="text-sm font-medium leading-6 text-gray-900 dark:text-white">Tags
                                                ({{ $user->tags->count() }})</dt>
                                            <dd
                                                class="mt-1 text-sm leading-6 text-gray-700 dark:text-gray-300 sm:col-span-2 sm:mt-0">
                                                @if($user->tags->isNotEmpty())
                                                    <div class="flex flex-wrap gap-2">
                                                        @foreach($user->tags as $tag)
                                                            <span class="inline-flex items-center rounded-md px-2 py-1 text-xs font-medium ring-1 ring-inset"
                                                                style="background-color: {{ $tag->color }}22; color: {{ $tag->color }}; border-color: {{ $tag->color }}44;">
                                                                {{ $tag->name }}
                                                            </span>
                                                        @endforeach
                                                    </div>
                                                @else
                                                    <p class="text-gray-500 dark:text-gray-400 italic">No tags assigned</p>
                                                @endif
                                            </dd>
                                        </div>
                                    @endif

                                    @if($canViewSensitiveInfo)
                                    <div class="px-4 py-6 sm:grid sm:grid-cols-3 sm:gap-4 sm:px-0">
                                        <dt class="text-sm font-medium leading-6 text-gray-900 dark:text-white">This Fiscal
                                        </dt>
                                        <dd
                                            class="mt-1 text-sm leading-6 text-gray-700 dark:text-gray-300 sm:col-span-2 sm:mt-0">
                                            {{ format_hours($user->totalHoursForCurrentFiscalLedger()) }} hours
                                        </dd>
                                    </div>

                                    <div class="px-4 py-6 sm:grid sm:grid-cols-3 sm:gap-4 sm:px-0">
                                        <dt class="text-sm font-medium leading-6 text-gray-900 dark:text-white">Lifetime
                                            Hours</dt>
                                        <dd
                                            class="mt-1 text-sm leading-6 text-gray-700 dark:text-gray-300 sm:col-span-2 sm:mt-0">
                                            {{ format_hours($user->totalVolunteerHours()) }} hours
                                        </dd>
                                    </div>

                                    <div class="px-4 py-6 sm:grid sm:grid-cols-3 sm:gap-4 sm:px-0">
                                        <dt class="text-sm font-medium leading-6 text-gray-900 dark:text-white">ConCat
                                            Status</dt>
                                        <dd
                                            class="mt-1 text-sm leading-6 text-gray-700 dark:text-gray-300 sm:col-span-2 sm:mt-0">
                                            @if($user->concat_user_id)
                                                <p class="text-green-700 dark:text-green-400">
                                                    <x-heroicon-s-check-circle class="w-4 h-4 inline -mt-0.5" />
                                                    Associated with a ConCat account
                                                </p>
                                                @if($user->concatRoleGrants->isNotEmpty())
                                                    <ul class="mt-2 space-y-1">
                                                        @foreach($user->concatRoleGrants as $grant)
                                                            <li class="text-xs text-gray-500 dark:text-gray-400">
                                                                {{ $grant->sector?->concatRoleMapping?->concat_role_name ?? $grant->concat_role_id }}
                                                                via {{ $grant->sector->name ?? 'Unknown Sector' }}
                                                            </li>
                                                        @endforeach
                                                    </ul>
                                                @endif
                                            @elseif($user->concat_checked_at)
                                                <p class="text-gray-500 dark:text-gray-400">
                                                    <x-heroicon-s-x-circle class="w-4 h-4 inline -mt-0.5" />
                                                    Not associated &mdash; no matching ConCat account was found for this email.
                                                </p>
                                            @else
                                                <p class="text-gray-400 dark:text-gray-500 italic">Not checked yet.</p>
                                            @endif
                                        </dd>
                                    </div>
                                    @endif
                                </dl>
                            </div>
                        </div>
                    </div>

            </div>
            
            <!-- Volunteer Activity Log Tabs -->
            @if($canViewSensitiveInfo)
            <div class="max-w-7xl mx-auto sm:px-6 lg:px-8 mt-6" x-data="{ activeTab: 'hours' }">
                <div class="bg-white dark:bg-gray-800 rounded-lg shadow-sm border border-gray-200 dark:border-gray-700 overflow-hidden">
                    <!-- Tabs Navigation -->
                    <div class="border-b border-gray-200 dark:border-gray-700">
                        {{-- Mobile: select dropdown --}}
                        <div class="sm:hidden px-4 pt-3 pb-1">
                            <label for="user-log-tab-select" class="sr-only">Select a tab</label>
                            <select id="user-log-tab-select"
                                x-model="activeTab"
                                class="block w-full rounded-md border-gray-300 dark:border-gray-600 dark:bg-gray-700 dark:text-white py-2 pl-3 pr-10 text-sm focus:border-brand-green focus:outline-none focus:ring-brand-green">
                                <option value="hours">Hour Log</option>
                                @if($canViewLedgerHistory)
                                <option value="ledger-history">Ledger History</option>
                                @endif
                                @feature('volunteer_events')
                                <option value="signups">Volunteer Signup Log</option>
                                @endfeature
                                @feature('one_off_events')
                                <option value="simple-events">Simple Events</option>
                                @endfeature
                            </select>
                        </div>

                        {{-- sm+: tab bar --}}
                        <nav class="-mb-px hidden sm:flex overflow-x-auto px-4 sm:px-6" aria-label="Tabs">
                            <button @click="activeTab = 'hours'" type="button"
                                :class="activeTab === 'hours' ? 'border-brand-green text-brand-green' : 'border-transparent text-gray-500 hover:border-gray-300 hover:text-gray-700 dark:text-gray-400 dark:hover:text-gray-300'"
                                class="whitespace-nowrap border-b-2 py-4 px-1 mr-8 text-sm font-medium flex-shrink-0">
                                Hour Log
                            </button>
                            @if($canViewLedgerHistory)
                            <button @click="activeTab = 'ledger-history'" type="button"
                                :class="activeTab === 'ledger-history' ? 'border-brand-green text-brand-green' : 'border-transparent text-gray-500 hover:border-gray-300 hover:text-gray-700 dark:text-gray-400 dark:hover:text-gray-300'"
                                class="whitespace-nowrap border-b-2 py-4 px-1 mr-8 text-sm font-medium flex-shrink-0">
                                Ledger History
                            </button>
                            @endif
                            @feature('volunteer_events')
                            <button @click="activeTab = 'signups'" type="button"
                                :class="activeTab === 'signups' ? 'border-brand-green text-brand-green' : 'border-transparent text-gray-500 hover:border-gray-300 hover:text-gray-700 dark:text-gray-400 dark:hover:text-gray-300'"
                                class="whitespace-nowrap border-b-2 py-4 px-1 mr-8 text-sm font-medium flex-shrink-0">
                                Volunteer Signup Log
                            </button>
                            @endfeature
                            @feature('one_off_events')
                            <button @click="activeTab = 'simple-events'" type="button"
                                :class="activeTab === 'simple-events' ? 'border-brand-green text-brand-green' : 'border-transparent text-gray-500 hover:border-gray-300 hover:text-gray-700 dark:text-gray-400 dark:hover:text-gray-300'"
                                class="whitespace-nowrap border-b-2 py-4 px-1 text-sm font-medium flex-shrink-0">
                                Simple Events
                            </button>
                            @endfeature
                        </nav>
                    </div>

                    <!-- Hour Log Tab -->
                    <div x-show="activeTab === 'hours'" x-cloak>
                        <div class="px-4 py-5 sm:px-6 border-b border-gray-200 dark:border-gray-700">
                            <div class="sm:flex sm:items-center sm:justify-between">
                                <div class="sm:flex-auto">
                                    <p class="text-sm text-gray-500 dark:text-gray-400">Recent volunteer hours logged for this user</p>
                                </div>
                                <div class="mt-4 sm:ml-16 sm:mt-0 sm:flex-none flex gap-2">
                            @if (Auth::user()->isAdmin() || Auth::user()->id == $user->id)
                                <a href="{{ route('hours.create', ['user' => $user->id]) }}"
                                    class="block rounded-md bg-brand-green px-2 py-1 text-center text-sm font-semibold text-white shadow-sm hover:bg-green-800 focus-visible:outline focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-indigo-600">
                                    <x-heroicon-m-clock class="w-4 inline" /> New Hour Log
                                </a>
                            @endif

                            @if(Auth::user()->isAdmin())
                                @if($user->hasValidHourSubmissionToken())
                                    <button
                                        onclick="copyToClipboard('{{ $user->getHourSubmissionUrl() }}')"
                                        class="block rounded-md bg-indigo-600 px-2 py-1 text-center text-sm font-semibold text-white shadow-sm hover:bg-indigo-700 focus-visible:outline focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-indigo-600"
                                        title="Copy hour submission link to clipboard"
                                    >
                                        <x-heroicon-m-link class="w-4 inline" /> Copy Hour Link
                                    </button>
                                @else
                                    <form action="{{ route('hours.generate-token', ['user' => $user->id]) }}" method="POST" class="inline">
                                        @csrf
                                        <button
                                            type="submit"
                                            class="block rounded-md bg-indigo-600 px-2 py-1 text-center text-sm font-semibold text-white shadow-sm hover:bg-indigo-700 focus-visible:outline focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-indigo-600"
                                            title="Generate a unique link for hour submission"
                                        >
                                            <x-heroicon-m-link class="w-4 inline" /> Generate Hour Link
                                        </button>
                                    </form>
                                @endif
                            @endif
                        </div>
                            </div>
                        </div>

                        <!-- Filter Controls -->
                        <div class="px-4 py-3 bg-gray-50 dark:bg-gray-900/50 border-b border-gray-200 dark:border-gray-700">
                            <form method="GET" action="{{ route('users.show', $user->id) }}" class="flex flex-wrap gap-3 items-center" id="hourFilterForm">
                                <div class="flex items-center gap-2">
                                    <label for="period-filter" class="text-xs font-medium text-gray-700 dark:text-gray-300 whitespace-nowrap">Filter by Period:</label>
                                    <select id="period-filter" name="period"
                                        onchange="saveScrollAndSubmit(this.form)"
                                        class="rounded-md border-gray-300 dark:border-gray-600 dark:bg-gray-800 dark:text-gray-200 text-sm py-1 px-2 focus:ring-2 focus:ring-indigo-500 focus:border-indigo-500">
                                        <option value="all" {{ $periodFilter === 'all' ? 'selected' : '' }}>All Periods</option>
                                        <option value="current" {{ $periodFilter === 'current' ? 'selected' : '' }}>Current Period</option>
                                        @foreach($fiscalLedgers as $ledger)
                                            <option value="{{ $ledger->id }}" {{ $periodFilter == $ledger->id ? 'selected' : '' }}>
                                                {{ $ledger->name }}
                                            </option>
                                        @endforeach
                                    </select>
                                </div>

                                <div class="flex items-center gap-2">
                                    <label for="date-filter" class="text-xs font-medium text-gray-700 dark:text-gray-300 whitespace-nowrap">Date Range:</label>
                                    <select id="date-filter" name="date"
                                        onchange="saveScrollAndSubmit(this.form)"
                                        class="rounded-md border-gray-300 dark:border-gray-600 dark:bg-gray-800 dark:text-gray-200 text-sm py-1 px-2 focus:ring-2 focus:ring-indigo-500 focus:border-indigo-500">
                                        <option value="all" {{ $dateFilter === 'all' ? 'selected' : '' }}>All Time</option>
                                        <option value="14days" {{ $dateFilter === '14days' ? 'selected' : '' }}>Last 14 Days</option>
                                        <option value="30days" {{ $dateFilter === '30days' ? 'selected' : '' }}>Last 30 Days</option>
                                    </select>
                                </div>

                                @if($periodFilter !== 'all' || $dateFilter !== 'all')
                                    <a href="{{ route('users.show', $user->id) }}"
                                       class="text-xs text-indigo-600 dark:text-indigo-400 hover:text-indigo-800 dark:hover:text-indigo-300 font-medium">
                                        Clear Filters
                                    </a>
                                @endif
                            </form>
                        </div>

                        <script>
                            function saveScrollAndSubmit(form) {
                                sessionStorage.setItem('userShowScrollPos', window.scrollY);
                                form.submit();
                            }

                            // Restore scroll position after page load
                            document.addEventListener('DOMContentLoaded', function() {
                                const scrollPos = sessionStorage.getItem('userShowScrollPos');
                                if (scrollPos) {
                                    window.scrollTo(0, parseInt(scrollPos));
                                    sessionStorage.removeItem('userShowScrollPos');
                                }
                            });
                        </script>

                        <div class="px-4 py-4 sm:px-6">
                            <div class="overflow-x-auto">
                                <table class="min-w-full divide-y divide-gray-300 dark:divide-gray-600">
                                    <thead>
                                        <tr>
                                            <th scope="col"
                                                class="whitespace-nowrap px-2 py-3.5 text-left text-sm font-semibold text-gray-900 dark:text-gray-200">
                                                Short Description</th>
                                            <th scope="col"
                                                class="whitespace-nowrap px-2 py-3.5 text-left text-sm font-semibold text-gray-900 dark:text-gray-200 hidden md:table-cell">
                                                Sector, Department</th>
                                            <th scope="col"
                                                class="whitespace-nowrap px-2 py-3.5 text-left text-sm font-semibold text-gray-900 dark:text-gray-200 w-32">
                                                Amount</th>
                                            <th scope="col"
                                                class="whitespace-nowrap px-2 py-3.5 text-center text-sm font-semibold text-gray-900 dark:text-gray-200 w-32 hidden sm:table-cell">
                                                Task Date</th>
                                            <th scope="col"
                                                class="whitespace-nowrap px-2 py-3.5 text-left text-sm font-semibold text-gray-900 dark:text-gray-200 w-16 hidden sm:table-cell">
                                                Notes</th>
                                            <th scope="col" class="relative w-16 whitespace-nowrap py-3.5 pl-3 pr-4 sm:pr-0">
                                                <span class="sr-only">Edit</span>
                                            </th>
                                        </tr>
                                    </thead>
                                    <tbody class="divide-y divide-gray-200">
                                        @forelse ($volunteerHours as $volunteerHour)
                                            <tr class="even:bg-gray-50 even:dark:bg-gray-800/25">
                                                <td
                                                    class="whitespace-nowrap px-2 py-2 text-sm font-medium text-gray-600 dark:text-gray-300">
                                                    <a href="{{ route('hours.show', $volunteerHour->id) }}"
                                                        class="text-slate-500">
                                                        @if ($volunteerHour->description)
                                                            {{ $volunteerHour->description }}
                                                        @else
                                                            <span class="text-xs text-gray-300">Description Not Provided</span>
                                                        @endif
                                                    </a>
                                                </td>
                                                <td
                                                    class="whitespace-nowrap px-2 py-2 text-sm font-medium text-gray-400 dark:text-gray-300 hidden md:table-cell">
                                                    @if ($volunteerHour->hasDepartment())
                                                        {{ $volunteerHour->department->sector->name ?? '-' }} /
                                                        {{ $volunteerHour->department->name ?? '' }}
                                                    @else
                                                        <span class="text-xs text-gray-300">Department Not Provided</span>
                                                    @endif
                                                </td>
                                                <td class="whitespace-nowrap px-2 py-2 text-sm text-gray-500 dark:text-gray-300"
                                                    title="{{ $volunteerHour->fiscalLedger->name ?? '???' }}">
                                                    {{ format_hours($volunteerHour->hours) }} hrs
                                                </td>
                                                <td
                                                    class="whitespace-nowrap px-2 py-2 text-sm text-gray-500 dark:text-gray-300 hidden sm:table-cell text-center">
                                                    @if (isset($volunteerHour->volunteer_date))
                                                        {{ $volunteerHour->volunteer_date->diffForHumans() ?? '-' }}
                                                        <div class="text-xs text-gray-400 dark:text-gray-500">
                                                            {{ $volunteerHour->volunteer_date->format('M j, Y') }}</div>
                                                    @else
                                                        <span class="text-xs text-gray-300">Date not logged</span>
                                                    @endif
                                                </td>
                                                <td
                                                    class="whitespace-nowrap px-2 py-2 text-sm text-gray-500 dark:text-gray-300 hidden sm:table-cell">
                                                    @if ($volunteerHour->hasNotes())
                                                        <x-heroicon-o-check title="{{ $volunteerHour->notes ?? '' }}"
                                                            class="w-4" />
                                                    @else
                                                        <span class="text-xs text-gray-300">-</span>
                                                    @endif
                                                </td>
                                                <td
                                                    class="relative whitespace-nowrap py-2 pl-3 pr-4 text-right text-sm font-medium sm:pr-0">
                                                    <a href="{{ route('hours.show', $volunteerHour->id) }}"
                                                        class="text-blue-400 hover:text-blue-500 px-1">View<span
                                                            class="sr-only"></span></a>
                                                    @if (Auth::user()->isAdmin() || (Auth::user()->id == $volunteerHour->user_id && (!app_setting('require_department_for_self_report', false) || Auth::user()->hasDept())))
                                                        <a href="{{ route('hours.edit', $volunteerHour->id) }}"
                                                            class="text-blue-400 hover:text-blue-500 px-1">Edit<span
                                                                class="sr-only"></span></a>
                                                    @endif
                                                </td>
                                            </tr>
                                        @empty
                                            <tr>
                                                <td class="whitespace-nowrap px-3 py-5 text-sm text-gray-500 text-center"
                                                    colspan="6">No hours logged for this user...</td>
                                            </tr>
                                        @endforelse
                                    </tbody>
                                </table>
                            </div>
                            <div class="px-4 py-3 border-t border-gray-200 dark:border-gray-700">
                                {{ $volunteerHours->links('components.compact-pagination') }}
                            </div>
                        </div>
                    </div>

                    <!-- Ledger History Tab -->
                    @if($canViewLedgerHistory)
                    <div x-show="activeTab === 'ledger-history'" x-cloak>
                        <div class="px-4 py-5 sm:px-6 border-b border-gray-200 dark:border-gray-700">
                            <p class="text-sm text-gray-500 dark:text-gray-400">Total volunteer hours by fiscal ledger</p>
                        </div>
                        <div class="px-4 py-4 sm:px-6">
                            <div class="overflow-x-auto">
                                <table class="min-w-full divide-y divide-gray-300 dark:divide-gray-600">
                                    <thead>
                                        <tr>
                                            <th scope="col" class="whitespace-nowrap px-2 py-3.5 text-left text-sm font-semibold text-gray-900 dark:text-gray-200">Fiscal Ledger</th>
                                            <th scope="col" class="whitespace-nowrap px-2 py-3.5 text-left text-sm font-semibold text-gray-900 dark:text-gray-200 hidden sm:table-cell">Period</th>
                                            <th scope="col" class="whitespace-nowrap px-2 py-3.5 text-right text-sm font-semibold text-gray-900 dark:text-gray-200 hidden sm:table-cell">Entries</th>
                                            <th scope="col" class="whitespace-nowrap px-2 py-3.5 text-right text-sm font-semibold text-gray-900 dark:text-gray-200">Total Hours</th>
                                        </tr>
                                    </thead>
                                    <tbody class="divide-y divide-gray-200 dark:divide-gray-700">
                                        @forelse ($ledgerHistory as $entry)
                                            <tr class="even:bg-gray-50 even:dark:bg-gray-800/25">
                                                <td class="whitespace-nowrap px-2 py-2 text-sm font-medium text-gray-600 dark:text-gray-300">
                                                    @if ($entry['ledger'])
                                                        {{ $entry['ledger']->name }}
                                                        @if ($currentLedger && $currentLedger->id === $entry['ledger']->id)
                                                            <span class="ml-1 inline-flex items-center rounded-full bg-green-100 px-2 py-0.5 text-xs font-medium text-green-800 dark:bg-green-900/50 dark:text-green-300">Current</span>
                                                        @endif
                                                    @else
                                                        <span class="text-gray-400 dark:text-gray-500 italic">No Ledger Assigned</span>
                                                    @endif
                                                </td>
                                                <td class="whitespace-nowrap px-2 py-2 text-sm text-gray-500 dark:text-gray-400 hidden sm:table-cell">
                                                    @if ($entry['ledger'])
                                                        {{ $entry['ledger']->start_date?->format('M j, Y') }} &ndash; {{ $entry['ledger']->end_date?->format('M j, Y') }}
                                                    @else
                                                        <span class="text-xs text-gray-300">-</span>
                                                    @endif
                                                </td>
                                                <td class="whitespace-nowrap px-2 py-2 text-sm text-right text-gray-500 dark:text-gray-300 hidden sm:table-cell">
                                                    {{ $entry['entry_count'] }}
                                                </td>
                                                <td class="whitespace-nowrap px-2 py-2 text-sm text-right font-semibold text-gray-700 dark:text-gray-200">
                                                    {{ format_hours($entry['total_hours']) }} hrs
                                                </td>
                                            </tr>
                                        @empty
                                            <tr>
                                                <td class="whitespace-nowrap px-3 py-5 text-sm text-gray-500 text-center" colspan="4">No hours logged for this user...</td>
                                            </tr>
                                        @endforelse
                                    </tbody>
                                    @if ($ledgerHistory->isNotEmpty())
                                        <tfoot>
                                            <tr class="border-t-2 border-gray-300 dark:border-gray-600">
                                                <td class="px-2 py-3 text-sm font-semibold text-gray-900 dark:text-gray-200">All Ledgers</td>
                                                <td class="hidden sm:table-cell"></td>
                                                <td class="px-2 py-3 text-sm text-right text-gray-500 dark:text-gray-300 hidden sm:table-cell">{{ $ledgerHistory->sum('entry_count') }}</td>
                                                <td class="px-2 py-3 text-sm text-right font-semibold text-gray-900 dark:text-gray-200">{{ format_hours($ledgerHistory->sum('total_hours')) }} hrs</td>
                                            </tr>
                                        </tfoot>
                                    @endif
                                </table>
                            </div>
                        </div>
                    </div>
                    @endif

                    <!-- Volunteer Signup Log Tab -->
                    @feature('volunteer_events')
                    <div x-show="activeTab === 'signups'" x-cloak>
                        <div class="px-4 py-5 sm:px-6 border-b border-gray-200 dark:border-gray-700">
                            <p class="text-sm text-gray-500 dark:text-gray-400">Shift signups and volunteer slots for this user</p>
                        </div>
                        <div class="overflow-x-auto">
                            <table class="min-w-full divide-y divide-gray-300 dark:divide-gray-600">
                                    <thead>
                                        <tr>
                                            <th scope="col"
                                                class="whitespace-nowrap px-2 py-3.5 text-left text-sm font-semibold text-gray-900 dark:text-gray-200">
                                                Event/Task Name</th>
                                            <th scope="col"
                                                class="whitespace-nowrap px-2 py-3.5 text-left text-sm font-semibold text-gray-900 dark:text-gray-200 w-32">
                                                Duration</th>
                                            <th scope="col"
                                                class="whitespace-nowrap px-2 py-3.5 text-left text-sm font-semibold text-gray-900 dark:text-gray-200 w-32 hidden sm:table-cell">
                                                Start Time</th>
                                            <th scope="col"
                                                class="whitespace-nowrap px-2 py-3.5 text-left text-sm font-semibold text-gray-900 dark:text-gray-200 w-32 hidden sm:table-cell">
                                                End Time</th>
                                            <th scope="col"
                                                class="relative w-16 whitespace-nowrap py-3.5 pl-3 pr-4 sm:pr-0">
                                                <span class="sr-only">View</span>
                                            </th>
                                        </tr>
                                    </thead>
                                    <tbody class="divide-y divide-gray-200">
                                        @forelse ($user->shifts->groupBy('event.name') as $eventName => $shifts)
                                            {{-- Event Header Row --}}
                                            <tr class="bg-gray-100 dark:bg-gray-800">
                                                <td colspan="6" class="px-2 py-2 text-sm font-bold text-gray-700 dark:text-gray-100">
                                                    {{ $eventName }}
                                                </td>
                                            </tr>

                                            @foreach ($shifts as $shift)
                                                <tr class="even:bg-gray-50 even:dark:bg-gray-800/25">
                                                    <td class="whitespace-nowrap pl-10 pr-2 py-2 text-sm font-medium text-gray-600 dark:text-gray-300">
                                                        {{ $shift->name ?? 'Unnamed Shift' }}
                                                    </td>
                                                    <td class="whitespace-nowrap px-2 py-2 text-sm text-gray-500 dark:text-gray-300">
                                                        {{ \Carbon\Carbon::parse($shift->start_time)->diffForHumans(\Carbon\Carbon::parse($shift->end_time), true) }}
                                                    </td>
                                                    <td class="whitespace-nowrap px-2 py-2 text-sm text-gray-500 dark:text-gray-300 hidden sm:table-cell">
                                                        {{ \Carbon\Carbon::parse($shift->start_time)->format('M d, g:i A') }}
                                                    </td>
                                                    <td class="whitespace-nowrap px-2 py-2 text-sm text-gray-500 dark:text-gray-300 hidden sm:table-cell">
                                                        {{ \Carbon\Carbon::parse($shift->end_time)->format('M d, g:i A') }}
                                                    </td>
                                                    <td class="relative whitespace-nowrap py-2 pl-3 pr-4 text-right text-sm font-medium sm:pr-0">
                                                        {{-- <a href="{{ route('events.shifts.show', [$shift->event_id, $shift->id]) }}"
                                                            class="text-blue-400 hover:text-blue-500 px-1">View</a> --}}
                                                    </td>
                                                </tr>
                                            @endforeach
                                        @empty
                                            <tr class="dark:bg-gray-800">
                                                <td colspan="6" class="px-2 py-2 text-sm text-center text-gray-700 dark:text-gray-100">
                                                    No Slots Signed up
                                                </td>
                                            </tr>
                                        @endforelse
                                    </tbody>
                                </table>
                            </div>
                    </div>
                    @endfeature

                    <!-- Simple Events Tab -->
                    @feature('one_off_events')
                    <div x-show="activeTab === 'simple-events'" x-cloak>
                        <div class="px-4 py-5 sm:px-6 border-b border-gray-200 dark:border-gray-700">
                            <p class="text-sm text-gray-500 dark:text-gray-400">Simple events this user has RSVP'd for or checked in to</p>
                        </div>
                        <div class="overflow-x-auto">
                            <table class="min-w-full divide-y divide-gray-300 dark:divide-gray-600">
                                <thead>
                                    <tr>
                                        <th scope="col"
                                            class="whitespace-nowrap px-2 py-3.5 text-left text-sm font-semibold text-gray-900 dark:text-gray-200">
                                            Event Name</th>
                                        <th scope="col"
                                            class="whitespace-nowrap px-2 py-3.5 text-left text-sm font-semibold text-gray-900 dark:text-gray-200 w-40">
                                            Status</th>
                                        <th scope="col"
                                            class="whitespace-nowrap px-2 py-3.5 text-left text-sm font-semibold text-gray-900 dark:text-gray-200 w-32 hidden sm:table-cell">
                                            Event Date</th>
                                        <th scope="col" class="relative w-16 whitespace-nowrap py-3.5 pl-3 pr-4 sm:pr-0">
                                            <span class="sr-only">View</span>
                                        </th>
                                    </tr>
                                </thead>
                                <tbody class="divide-y divide-gray-200">
                                    @forelse ($simpleEvents as $entry)
                                        <tr class="even:bg-gray-50 even:dark:bg-gray-800/25">
                                            <td class="whitespace-nowrap px-2 py-2 text-sm font-medium text-gray-600 dark:text-gray-300">
                                                <a href="{{ route('simple-volunteer-events.show', $entry['event']) }}" class="text-slate-500 hover:text-brand-green">
                                                    {{ $entry['event']->name }}
                                                </a>
                                            </td>
                                            <td class="whitespace-nowrap px-2 py-2 text-sm">
                                                @if ($entry['checked_in'])
                                                    <span class="inline-flex items-center gap-1 rounded-full bg-slate-100 dark:bg-green-800/30 px-2 py-1 text-xs font-medium text-slate-800 dark:text-green-400">
                                                        <x-heroicon-m-check-circle class="w-3 h-3"/>
                                                        Checked In
                                                    </span>
                                                @elseif ($entry['rsvped'])
                                                    <span class="inline-flex items-center gap-1 rounded-full bg-purple-100 dark:bg-purple-900/30 px-2 py-1 text-xs font-medium text-purple-700 dark:text-purple-400">
                                                        <x-heroicon-m-hand-raised class="w-3 h-3"/>
                                                        RSVP'd
                                                    </span>
                                                @endif
                                            </td>
                                            <td class="whitespace-nowrap px-2 py-2 text-sm text-gray-500 dark:text-gray-300 hidden sm:table-cell">
                                                {{ $entry['event']->start_time->format('M d, Y g:i A') }}
                                            </td>
                                            <td class="relative whitespace-nowrap py-2 pl-3 pr-4 text-right text-sm font-medium sm:pr-0">
                                                <a href="{{ route('simple-volunteer-events.show', $entry['event']) }}"
                                                    class="text-blue-400 hover:text-blue-500 px-1">View<span
                                                        class="sr-only"></span></a>
                                            </td>
                                        </tr>
                                    @empty
                                        <tr>
                                            <td class="whitespace-nowrap px-3 py-5 text-sm text-gray-500 text-center"
                                                colspan="4">No simple events RSVP'd or checked in to...</td>
                                        </tr>
                                    @endforelse
                                </tbody>
                            </table>
                        </div>
                    </div>
                    @endfeature
                </div>
            </div>
            @endif
        </div>
    @endauth
    
    <script>
        function copyToClipboard(text) {
            navigator.clipboard.writeText(text).then(function() {
                // Show success feedback
                alert('Hour submission link copied to clipboard!');
            }, function(err) {
                console.error('Could not copy text: ', err);
                alert('Failed to copy link. Please try again.');
            });
        }

        @if(session('copy_to_clipboard'))
            // Automatically copy to clipboard on page load if we have a URL to copy
            document.addEventListener('DOMContentLoaded', function() {
                const urlToCopy = @json(session('copy_to_clipboard'));
                navigator.clipboard.writeText(urlToCopy).then(function() {
                    console.log('Hour submission link automatically copied to clipboard!');
                }, function(err) {
                    console.error('Could not automatically copy text: ', err);
                });
            });
        @endif
    </script>
</x-app-layout>
