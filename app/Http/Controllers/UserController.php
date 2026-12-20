<?php

namespace App\Http\Controllers;

use App\Mail\TestEmail;
use App\Models\CommunicationLog;
use App\Models\CustomField;
use App\Models\CustomFieldValue;
use App\Models\Department;
use App\Models\FiscalLedger;
use App\Models\Sector;
use App\Models\Tag;
use App\Models\User;
use App\Rules\NotBlacklisted;
use App\Services\ConcatService;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Redirect;
use Illuminate\Support\Facades\Response as FacadeResponse;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Rules;
use Illuminate\View\View;

class UserController extends Controller
{
    /**
     * Display a listing of the resource.
     */
    public function index(Request $request)
    {
        // When enabled, users without a department cannot access this page (admins and manage-users are exempt)
        if (app_setting('require_department_for_user_index', false)) {
            $user = Auth::user();
            if ($user && ! $user->isAdmin() && ! $user->hasPermission('manage-users') && $user->departments->isEmpty()) {
                abort(403, 'You must be assigned to a department to view this page.');
            }
        }

        $search = $request->input('search');

        $sort = $request->input('sort', 'name'); // Default sort column
        $direction = $request->input('direction', 'asc'); // Default sort direction

        // Filter inputs
        $departmentFilter = $request->input('departments', []);
        $tagFilter = $request->input('tags', []);
        $statusFilter = $request->input('status');
        $departmentStatus = $request->input('department_status');

        // Get the current fiscal ledger
        $currentLedger = FiscalLedger::where('start_date', '<=', now())
            ->where('end_date', '>=', now())
            ->first();

        // Get departments and tags for filter dropdowns
        $departments = Department::orderBy('name')->get();
        $tags = Tag::forUsers()->orderBy('name')->get();

        $trashedUsers = User::onlyTrashed()->get();

        // Without a current fiscal ledger, hours-based data can't be calculated,
        // so prompt the user to set one up instead of querying for users.
        if (! $currentLedger) {
            return view('users.index', [
                'noLedger' => true,
                'users' => null,
                'sort' => $sort,
                'direction' => $direction,
                'trashedUsers' => $trashedUsers,
                'departments' => $departments,
                'tags' => $tags,
            ]);
        }

        // Query users
        $users = User::query()
            ->when($search, function (Builder $query) use ($search) {
                $query->where('name', 'like', '%'.$search.'%') // Search by name
                    ->orWhere('first_name', 'like', '%'.$search.'%') // Search by first legal name
                    ->orWhere('last_name', 'like', '%'.$search.'%') // Search by last legal name
                    ->orWhere('email', 'like', '%'.$search.'%') // Search by email
                    ->orWhere('vol_code', $search); // Search by volunteer code
            })
            ->when(! empty($departmentFilter), function (Builder $query) use ($departmentFilter) {
                $query->whereHas('departments', function ($q) use ($departmentFilter) {
                    $q->whereIn('departments.id', $departmentFilter);
                });
            })
            ->when($departmentStatus === 'no_department', function (Builder $query) {
                $query->doesntHave('departments');
            })
            ->when($departmentStatus === 'has_department', function (Builder $query) {
                $query->has('departments');
            })
            ->when(! empty($tagFilter), function (Builder $query) use ($tagFilter) {
                $query->whereHas('tags', function ($q) use ($tagFilter) {
                    $q->whereIn('tags.id', $tagFilter);
                });
            })
            ->when($statusFilter === 'active', function (Builder $query) {
                $query->where('active', true);
            })
            ->when($statusFilter === 'inactive', function (Builder $query) {
                $query->where('active', false);
            })
            ->when($sort === 'hours', function (Builder $query) use ($currentLedger, $direction) {
                $query->withSum(['volunteerHours' => function ($q) use ($currentLedger) {
                    $q->where('fiscal_ledger_id', $currentLedger->id);
                }], 'hours')
                    ->orderBy('volunteer_hours_sum_hours', $direction);
            }, function (Builder $query) use ($sort, $direction) {
                // When sorting by name and legal name is the prominent display, sort by legal name fields instead
                if ($sort === 'name' && app_setting('user_display_name', 'alias') === 'legal_name') {
                    $query->orderBy('first_name', $direction)->orderBy('last_name', $direction);
                } else {
                    $query->orderBy($sort, $direction);
                }
            })
            ->with(['departments.sector', 'headDepartments'])
            ->paginate(15);

        // Append the search term and filters to pagination links
        $users->appends($request->except('page'));

        return view('users.index', compact('users', 'sort', 'direction', 'trashedUsers', 'departments', 'tags'));
    }

    /**
     * Show the form for creating a new resource.
     * ADMINS ONLY; if the user is not an admin, redirect them to the users index
     */
    public function create(Request $request): View
    {
        if (Auth::check() && (Auth::user()->isAdmin() || Auth::user()->hasPermission('manage-users'))) {
            $sectors = Sector::all();
            $departments = [];

            return view('users.create', [
                'sectors' => $sectors,
                'departments' => $departments,
            ]);
        } else {
            abort(401);
        }
    }

    /**
     * Store a newly created resource in storage.
     */
    public function store(Request $request): RedirectResponse
    {
        if (Auth::check() && (Auth::user()->isAdmin() || Auth::user()->hasPermission('manage-users'))) {
            // Validate the incoming request data
            $validated = $request->validate([
                'name' => ['required', 'string', 'max:255'],
                'first_name' => ['nullable', 'string', 'max:255', new NotBlacklisted('name', $request->first_name, $request->last_name)],
                'last_name' => ['nullable', 'string', 'max:255'],
                'pronouns' => ['nullable', 'string', 'max:50'],
                'email' => ['required', 'string', 'lowercase', 'email', 'max:255', Rule::unique(User::class)->withoutTrashed(), new NotBlacklisted('email')],
                'password' => ['required', 'confirmed', Rules\Password::defaults()],
                'active' => ['required', 'boolean'], // Ensures 'active' is either 0 or 1 (boolean)
                'notes' => ['nullable', 'string', 'max:255'], // 'notes' can be a string, maximum 255 characters, or null
                'primary_sector_id' => ['nullable', 'integer', 'exists:sectors,id'],   // Ensure 'sector' is a valid integer and exists in the sectors table
                'primary_dept_id' => ['nullable', 'integer', 'exists:departments,id'], // Ensure 'sector' is a valid integer and exists in the sectors table
                'admin' => ['boolean'], // Ensures 'admin' is either 0 or 1 (boolean), defaults to 0
            ]);

            // Only admins may set the admin flag; non-admins always create regular users
            if (! Auth::user()->isAdmin()) {
                $validated['admin'] = 0;
            }

            // Check if a user with the same email exists and is soft-deleted
            $existingUser = User::where('email', $validated['email'])->withTrashed()->first();

            if ($existingUser && $existingUser->trashed()) {
                // User found but not soft-deleted, update instead of create
                $user = $existingUser;
                $user->restore();
                $user->update($validated);
            } else {
                // Create new user
                $user = User::create($validated);
            }

            // Optionally, flash a success message to the session
            return redirect()->route('users.index')
                ->with('success', [
                    'message' => "Volunteer <span class=\"text-brand-green\">{$user->name}</span> created successfully",
                    'action_text' => 'View User',
                    'action_url' => route('users.show', $user->id),
                ]);
        } else {
            abort(401);
        }
    }

    /**
     * Display the specified resource.
     */
    public function show(Request $request, string $id)
    {

        $user = User::with([
            'volunteerHours.department.sector',
            'shifts.event',
            'auditLogs.user',
            'departments.sector',
            'sector',
            'userNotes.creator',
            'tags',
            'oneOffEventRsvps.event',
            'oneOffEventCheckIns.event',
        ])->findOrFail($id);

        // Get filter parameters
        $periodFilter = $request->input('period', 'all');
        $dateFilter = $request->input('date', 'all');

        // Build the query
        $query = $user->volunteerHours()
            ->with(['department.sector']);

        // Apply fiscal period filter
        if ($periodFilter !== 'all') {
            if ($periodFilter === 'current') {
                // Current fiscal period
                $currentLedger = FiscalLedger::where('start_date', '<=', now())
                    ->where('end_date', '>=', now())
                    ->first();
                if ($currentLedger) {
                    $query->where('fiscal_ledger_id', $currentLedger->id);
                }
            } else {
                // Specific fiscal ledger
                $query->where('fiscal_ledger_id', $periodFilter);
            }
        }

        // Apply date range filter
        if ($dateFilter === '14days') {
            $query->where(function ($q) {
                $q->where('volunteer_date', '>=', now()->subDays(14))
                    ->orWhere(function ($q2) {
                        $q2->whereNull('volunteer_date')
                            ->where('created_at', '>=', now()->subDays(14));
                    });
            });
        } elseif ($dateFilter === '30days') {
            $query->where(function ($q) {
                $q->where('volunteer_date', '>=', now()->subDays(30))
                    ->orWhere(function ($q2) {
                        $q2->whereNull('volunteer_date')
                            ->where('created_at', '>=', now()->subDays(30));
                    });
            });
        }

        $volunteerHours = $query
            ->orderByRaw('COALESCE(volunteer_date, created_at) DESC')
            ->paginate(15)
            ->appends($request->query());

        // Get timeline events for the sidebar (limited to 12)
        $timelineEvents = $user->getTimelineEvents()->take(12);

        // Get note counts for admins
        $totalNotes = $user->userNotes()->count();
        $writeupCount = $user->userNotes()->where('type', 'Writeup')->count();

        // Get all fiscal ledgers for filter dropdown
        $fiscalLedgers = FiscalLedger::orderBy('start_date', 'desc')->get();

        // Get current fiscal ledger info
        $currentLedger = FiscalLedger::where('start_date', '<=', now())
            ->where('end_date', '>=', now())
            ->first();

        $canViewLedgerHistory = Auth::user()->isAdmin() || Auth::id() === $user->id;
        $ledgerHistory = $canViewLedgerHistory ? $this->ledgerHistoryFor($user) : collect();

        // Merge RSVPs and check-ins into a single "Simple Events" list, keyed by event
        $simpleEvents = $user->oneOffEventRsvps
            ->filter(fn ($rsvp) => $rsvp->event !== null)
            ->keyBy('one_off_event_id')
            ->map(fn ($rsvp) => [
                'event' => $rsvp->event,
                'rsvped' => true,
                'checked_in' => false,
                'checked_in_at' => null,
            ]);

        $user->oneOffEventCheckIns
            ->filter(fn ($checkIn) => $checkIn->event !== null)
            ->each(function ($checkIn) use ($simpleEvents) {
                $existing = $simpleEvents->get($checkIn->one_off_event_id, [
                    'event' => $checkIn->event,
                    'rsvped' => false,
                    'checked_in' => false,
                    'checked_in_at' => null,
                ]);

                $existing['checked_in'] = true;
                $existing['checked_in_at'] = $checkIn->checked_in_at;

                $simpleEvents->put($checkIn->one_off_event_id, $existing);
            });

        $simpleEvents = $simpleEvents->sortByDesc(fn ($entry) => $entry['event']->start_time)->values();

        return view('users.show', [
            'user' => $user,
            'volunteerHours' => $volunteerHours,
            'timelineEvents' => $timelineEvents,
            'totalNotes' => $totalNotes,
            'writeupCount' => $writeupCount,
            'fiscalLedgers' => $fiscalLedgers,
            'currentLedger' => $currentLedger,
            'periodFilter' => $periodFilter,
            'dateFilter' => $dateFilter,
            'simpleEvents' => $simpleEvents,
            'canViewLedgerHistory' => $canViewLedgerHistory,
            'ledgerHistory' => $ledgerHistory,
        ]);
    }

    /**
     * Total a user's volunteer hours per fiscal ledger, newest ledger first.
     *
     * @return Collection<int, array{ledger: ?FiscalLedger, total_hours: float, entry_count: int}>
     */
    protected function ledgerHistoryFor(User $user): Collection
    {
        $totals = $user->volunteerHours()
            ->toBase()
            ->selectRaw('fiscal_ledger_id, SUM(hours) as total_hours, COUNT(*) as entry_count')
            ->groupBy('fiscal_ledger_id')
            ->get();

        $ledgers = FiscalLedger::withTrashed()
            ->whereIn('id', $totals->pluck('fiscal_ledger_id')->filter())
            ->get()
            ->keyBy('id');

        return $totals
            ->map(fn ($row) => [
                'ledger' => $row->fiscal_ledger_id ? $ledgers->get($row->fiscal_ledger_id) : null,
                'total_hours' => (float) $row->total_hours,
                'entry_count' => (int) $row->entry_count,
            ])
            ->sortByDesc(fn (array $entry) => $entry['ledger']?->start_date?->timestamp ?? PHP_INT_MIN)
            ->values();
    }

    /**
     * Display the full timeline for a user with pagination.
     */
    public function timeline(Request $request, string $id): View
    {
        // Only users with manage-users permission or admins can view timelines
        if (! auth()->user()->isAdmin() && ! auth()->user()->hasPermission('manage-users')) {
            abort(403, 'Unauthorized to view user timelines.');
        }

        $user = User::with([
            'volunteerHours.department.sector',
            'shifts.event',
            'auditLogs.user',
            'userNotes.creator',
        ])->findOrFail($id);

        // Get all timeline events
        $allEvents = $user->getTimelineEvents();

        // Manually paginate the collection
        $perPage = 20;
        $currentPage = $request->input('page', 1);
        $timelineEvents = new LengthAwarePaginator(
            $allEvents->forPage($currentPage, $perPage),
            $allEvents->count(),
            $perPage,
            $currentPage,
            ['path' => $request->url(), 'query' => $request->query()]
        );

        return view('users.timeline', [
            'user' => $user,
            'timelineEvents' => $timelineEvents,
        ]);
    }

    /**
     * Show the form for editing the specified resource.
     */
    public function edit(Request $request, string $id = ''): View
    {
        if (Auth::check() && (Auth::user()->isAdmin() || Auth::user()->hasPermission('manage-users'))) {
            $user = User::with([
                'volunteerHours.department.sector',
                'shifts.event',
                'auditLogs.user',
                'departments.sector',
                'sector',
                'tags',
                'concatRoleGrants.sector.concatRoleMapping',
            ])->findOrFail($id);

            $departments = [];

            // Retrieve sectors with their departments, ordered by name
            $sectors = Sector::with(['departments' => function ($query) {
                $query->orderBy('name'); // Sort departments alphabetically within each sector
            }])->orderBy('name') // Sort sectors alphabetically
                ->get();

            // Get all tags
            $tags = Tag::forUsers()->orderBy('name')->get();

            // Get timeline events for the sidebar
            $timelineEvents = $user->getTimelineEvents()->take(20);

            $concatConfigured = app(ConcatService::class)->isConfigured();

            return view('users.edit', [
                'user' => $user,
                'sectors' => $sectors,
                'departments' => $departments,
                'tags' => $tags,
                'timelineEvents' => $timelineEvents,
                'concatConfigured' => $concatConfigured,
            ]);
        } else {
            abort(401);
        }
    }

    /**
     * Update the specified resource in storage.
     */
    public function update(Request $request, string $id): RedirectResponse
    {
        if (Auth::check() && (Auth::user()->isAdmin() || Auth::user()->hasPermission('manage-users'))) {
            // Validate the incoming request data
            $validated = $request->validate([
                'name' => ['required', 'string', 'max:255'],
                'first_name' => ['nullable', 'string', 'max:255'],
                'pronouns' => ['nullable', 'string', 'max:50'],
                'last_name' => ['nullable', 'string', 'max:255'],
                'email' => ['required', 'email', 'unique:users,email,'.$id],  // Ensure unique email except for this user
                'active' => ['required', 'boolean'],                     // Ensures 'active' is either 0 or 1 (boolean)
                'notes' => ['nullable', 'string'],                       // 'notes' can be a string, maximum 255 characters, or null
                'primary_sector_id' => ['nullable', 'integer', 'exists:sectors,id'],   // Ensure 'sector' is a valid integer and exists in the sectors table
                'primary_dept_id' => ['nullable', 'integer', 'exists:departments,id'],   // Ensure 'sector' is a valid integer and exists in the sectors table
                'admin' => ['boolean'], // Ensures 'admin' is either 0 or 1 (boolean), defaults to 0
                'departments' => 'nullable|array',
                'departments.*' => 'exists:departments,id',
                'tags' => 'nullable|array',
                'tags.*' => 'exists:tags,id',
            ]);

            // Find the user by ID
            $user = User::findOrFail($id);

            // Only admins may change the admin flag; non-admins cannot escalate privileges
            if (! Auth::user()->isAdmin()) {
                unset($validated['admin']);
            }

            // Update the user profile with the validated data
            $user->update($validated);

            // Sync departments
            $user->departments()->sync($validated['departments'] ?? []);

            // Sync tags
            $user->tags()->sync($validated['tags'] ?? []);

            // Handle custom fields
            $customFields = CustomField::active()->get();
            foreach ($customFields as $field) {
                $fieldKey = 'custom_field_'.$field->id;

                if ($request->has($fieldKey)) {
                    $value = $request->input($fieldKey);

                    // Handle checkbox fields (convert array to comma-separated string)
                    if ($field->field_type === 'checkbox' && is_array($value)) {
                        $value = implode(',', $value);
                    }

                    // Update or create the custom field value
                    CustomFieldValue::updateOrCreate(
                        [
                            'user_id' => $user->id,
                            'custom_field_id' => $field->id,
                        ],
                        [
                            'value' => $value,
                        ]
                    );
                } else {
                    // If field is not in request (e.g., unchecked checkboxes), delete the value
                    CustomFieldValue::where('user_id', $user->id)
                        ->where('custom_field_id', $field->id)
                        ->delete();
                }
            }

            // Optionally, flash a success message to the session
            return redirect()->route('users.show', $user->id)
                ->with('success', [
                    'message' => "Volunteer <span class=\"text-brand-green\">{$user->name}</span> updated successfully",
                    // 'action_text' => 'View User',
                    // 'action_url' => route('users.show', $user->id),
                ]);
        } else {
            abort(401);
        }
    }

    public function delete(Request $request, string $id): View
    {
        if ($request->user()->isAdmin()) {
            $user = User::findOrFail($id);

            return view('users.delete_confirm', [
                'user' => $user,
            ]);
        } else {
            abort(401);
        }
    }

    /**
     * Remove the specified resource from storage.
     */
    public function destroy(Request $request, string $id): RedirectResponse
    {
        if (Auth::check() && Auth::user()->isAdmin()) {
            $user = User::findOrFail($id);
            $user->delete();

            return redirect()->route('users.index')
                ->with('success', [
                    'message' => "Volunteer <span class=\"text-brand-red\">{$user->name}</span> deleted successfully",
                ]);
        } else {
            abort(401);
        }
    }

    /**
     * Reset a user's password and display the generated password to the admin.
     */
    public function resetPassword(Request $request, string $id): RedirectResponse
    {
        if (! Auth::check() || (! Auth::user()->isAdmin() && ! Auth::user()->hasPermission('manage-users'))) {
            abort(403);
        }

        $user = User::findOrFail($id);

        // Prevent resetting your own password through this flow
        if (Auth::id() === $user->id) {
            return redirect()->route('users.show', $user->id)
                ->with('error', 'You cannot reset your own password through this tool.');
        }

        // Generate a secure random password (16 characters)
        $newPassword = Str::password(16, letters: true, numbers: true, symbols: false);

        $user->password = Hash::make($newPassword);
        $user->save();

        Log::info('Admin password reset', [
            'admin_id' => Auth::id(),
            'target_user_id' => $user->id,
        ]);

        return redirect()->route('users.show', $user->id)
            ->with('password_reset', [
                'user_name' => $user->name,
                'password' => $newPassword,
            ]);
    }

    public function import_view(Request $request)
    {
        return view('users.import', []);
    }

    public function export(Request $request)
    {
        $search = $request->input('search');
        $sort = $request->input('sort', 'name');
        $direction = $request->input('direction', 'asc');

        // Filter inputs - same as index method
        $departmentFilter = $request->input('departments', []);
        $tagFilter = $request->input('tags', []);
        $statusFilter = $request->input('status');
        $departmentStatus = $request->input('department_status');

        // Get the current fiscal ledger
        $currentLedger = FiscalLedger::where('start_date', '<=', now())
            ->where('end_date', '>=', now())
            ->first();

        // Ensure we have a ledger to work with
        if (! $currentLedger) {
            abort(500, 'Current fiscal ledger not found.');
        }

        // Apply the same filters as index method
        $users = User::query()
            ->when($search, function (Builder $query) use ($search) {
                $query->where('name', 'like', '%'.$search.'%')
                    ->orWhere('first_name', 'like', '%'.$search.'%')
                    ->orWhere('last_name', 'like', '%'.$search.'%')
                    ->orWhere('email', 'like', '%'.$search.'%')
                    ->orWhere('vol_code', $search);
            })
            ->when(! empty($departmentFilter), function (Builder $query) use ($departmentFilter) {
                $query->whereHas('departments', function ($q) use ($departmentFilter) {
                    $q->whereIn('departments.id', $departmentFilter);
                });
            })
            ->when($departmentStatus === 'no_department', function (Builder $query) {
                $query->doesntHave('departments');
            })
            ->when($departmentStatus === 'has_department', function (Builder $query) {
                $query->has('departments');
            })
            ->when(! empty($tagFilter), function (Builder $query) use ($tagFilter) {
                $query->whereHas('tags', function ($q) use ($tagFilter) {
                    $q->whereIn('tags.id', $tagFilter);
                });
            })
            ->when($statusFilter === 'active', function (Builder $query) {
                $query->where('active', true);
            })
            ->when($statusFilter === 'inactive', function (Builder $query) {
                $query->where('active', false);
            })
            ->when($sort === 'hours', function (Builder $query) use ($currentLedger, $direction) {
                $query->withSum(['volunteerHours' => function ($q) use ($currentLedger) {
                    $q->where('fiscal_ledger_id', $currentLedger->id);
                }], 'hours')
                    ->orderBy('volunteer_hours_sum_hours', $direction);
            }, function (Builder $query) use ($sort, $direction) {
                $query->orderBy($sort, $direction);
            })
            ->get(); // Get all matching users (no pagination for export)

        // Define the CSV headers
        $headers = [
            'Content-Type' => 'text/csv',
            'Content-Disposition' => 'attachment; filename="users.csv"',
        ];

        // Create the CSV content
        $callback = function () use ($users) {
            $file = fopen('php://output', 'w');

            // Insert CSV column headers
            fputcsv($file, ['ID', 'Name', 'Active', 'Email', 'Departments', 'Sector', 'HoursThisPeriod', 'Created At', 'Updated At']);

            // Insert user data rows
            foreach ($users as $user) {
                $departments = $user->departments->map(function ($department) {
                    return "{$department->name} ({$department->sector->name})";
                })->join(', ');

                fputcsv($file, [
                    $user->id,
                    $user->name,
                    $user->active,
                    $user->email,
                    $departments ?? null,
                    $user->primary_sector_id ?? null,
                    $user->totalHoursForCurrentFiscalLedger(),
                    $user->created_at,
                    $user->updated_at,
                ]);
            }

            fclose($file);
        };

        // Return the CSV file as a stream
        return FacadeResponse::stream($callback, 200, $headers);
    }

    public function import(Request $request)
    {
        \Log::debug('CSV Import Started');
        // Validate the uploaded file
        $request->validate([
            'csv_file' => 'required|mimes:csv,txt|max:2048',
        ]);

        $newUsersCount = 0;
        $skippedUsersCount = 0;

        // Read the CSV file
        if (($handle = fopen($request->file('csv_file'), 'r')) !== false) {
            // Get the first row (headers) if needed
            $header = fgetcsv($handle, 1000, ',');

            // Loop through each row of the CSV
            while (($col = fgetcsv($handle, 1000, ',')) !== false) {
                if (! filter_var($col[1], FILTER_VALIDATE_EMAIL) || empty($col[0])) {
                    \Log::debug('Skipping Invalid Row');

                    continue;
                }

                // Assuming the CSV has the colimns in the correct order
                $name = $col[0];
                $email = $col[1];
                $password = $col[2];
                $fname = $col[3];
                $lname = $col[4];
                $sector = $col[5];
                $dept = $col[6];

                if ($sector == '') {
                    $sector = null;
                }

                if ($dept == '') {
                    $dept = null;
                }

                if ($password == '') {
                    $password = $fname.$lname.'!';
                    $password = strtolower($password);
                }

                \Log::info('Creating User', [
                    'name' => $name,
                    'email' => $email,
                    'password' => $password,
                    'fname' => $fname,
                    'lname' => $lname,
                    'sector' => $sector,
                    'dept' => $dept,
                ]);

                // Check if the user already exists by email
                $existingUser = User::where('email', $email)->first();

                // Create a new user or update if the user already exists
                if (! $existingUser) {
                    // Create new user if the email doesn't exist
                    User::create(
                        [
                            'name' => $name,
                            'email' => $email,
                            'first_name' => $fname,
                            'last_name' => $lname,
                            'primary_sector_id' => $sector,
                            'primary_dept_id' => $dept,
                            'password' => Hash::make($password), // Hash the password
                        ]
                    );
                    $newUsersCount++; // Increment new users counter
                } else {
                    $skippedUsersCount++; // Increment skipped users counter
                }
            }

            fclose($handle);

            return redirect()->route('users.index')
                ->with('success', [
                    'message' => "Import complete: {$newUsersCount} users added, {$skippedUsersCount} users skipped.",
                ]);
        }
    }

    public function search(Request $request)
    {
        abort_unless(
            auth()->user()->can('manage-users') || auth()->user()->can('manage-volunteer-events'),
            403
        );

        $searchTerm = $request->input('term');

        if (empty($searchTerm) || strlen($searchTerm) < 2) {
            return response()->json([]);
        }

        try {
            $users = User::where(function ($query) use ($searchTerm) {
                $query->where('name', 'LIKE', '%'.$searchTerm.'%')
                    ->orWhere('first_name', 'LIKE', '%'.$searchTerm.'%')
                    ->orWhere('last_name', 'LIKE', '%'.$searchTerm.'%')
                    ->orWhere('email', 'LIKE', '%'.$searchTerm.'%')
                    ->orWhere('vol_code', 'LIKE', '%'.$searchTerm.'%')
                    ->orWhereFullNameLike('%'.$searchTerm.'%');
            })
                ->where('active', true) // Only show active users
                ->select('id', 'first_name', 'last_name', 'name', 'email') // Select desired fields
                ->orderBy('name') // Order by name for consistent results
                ->take(10) // Limit results to a reasonable number
                ->get();

            Log::info('User search', [
                'term' => $searchTerm,
                'results_count' => $users->count(),
                'results' => $users->pluck('name')->toArray(),
            ]);

            return response()->json($users);
        } catch (\Exception $e) {
            Log::error('User search error', [
                'term' => $searchTerm,
                'error' => $e->getMessage(),
            ]);

            return response()->json(['error' => 'Search failed'], 500);
        }
    }

    public function orgChart()
    {
        $sectors = Sector::with([
            'departments' => fn ($q) => $q->orderBy('name'),
            'departments.heads',
            'departments.users' => fn ($q) => $q->orderBy('name')->select('users.id', 'users.name'),
        ])->orderBy('name')->get();

        return view('users.orgchart', compact('sectors'));
    }

    public function orgChartVisual()
    {
        $sectors = Sector::with([
            'departments' => fn ($q) => $q->orderBy('name'),
            'departments.heads',
            'departments.users' => fn ($q) => $q->orderBy('name')->select('users.id', 'users.name'),
        ])->orderBy('name')->get();

        $tree = [
            'name' => config('app.name', 'Organization'),
            'type' => 'root',
            'children' => $sectors->map(fn ($sector) => [
                'name' => $sector->name,
                'type' => 'sector',
                'children' => $sector->departments->map(fn ($dept) => [
                    'name' => $dept->name,
                    'type' => 'department',
                    'head' => $dept->heads->isEmpty() ? null : $dept->heads->map->name->join(', '),
                    'children' => $dept->users->map(fn ($user) => [
                        'name' => $user->name,
                        'type' => 'user',
                        'url' => route('users.show', $user->id),
                    ])->values()->toArray(),
                ])->values()->toArray(),
            ])->values()->toArray(),
        ];

        return view('users.orgchart-visual', compact('tree'));
    }

    public function restore($id)
    {
        $userListing = User::onlyTrashed()->findOrFail($id);

        // Restore the soft-deleted record
        $userListing->restore();

        return redirect()->route('users.index')
            ->with('success', [
                'message' => 'User Restored Successfully',
            ]);
    }

    public function nuke($id)
    {
        $user = User::onlyTrashed()->findOrFail($id);
        $user->forceDelete();

        return redirect()->route('users.index')
            ->with('success', [
                'message' => 'User permanently deleted.',
            ]);
    }

    /**
     * Display communications sent to a user
     */
    public function communications(string $id): View
    {
        $user = User::findOrFail($id);

        // Get communication logs for this user, ordered by most recent first
        $communications = $user->communicationLogs()
            ->with('sender')
            ->orderBy('created_at', 'desc')
            ->paginate(15);

        return view('users.communications', [
            'user' => $user,
            'communications' => $communications,
        ]);
    }

    /**
     * Send a test email to the user
     */
    public function sendTestEmail(string $id): RedirectResponse
    {
        $user = User::findOrFail($id);

        try {
            Mail::to($user->email)->send(new TestEmail($user));

            // Log the communication
            CommunicationLog::create([
                'user_id' => $user->id,
                'type' => 'email',
                'subject' => 'Test Email from MNFursVolunteers',
                'message' => 'This is a test email from the MNFursVolunteers system.',
                'recipient_email' => $user->email,
                'status' => 'sent',
                'sent_by' => auth()->id(),
                'metadata' => [
                    'email_type' => 'test_email',
                ],
            ]);

            return redirect()->route('users.communications', $user->id)
                ->with('success', [
                    'message' => "Test email sent successfully to {$user->email}",
                ]);
        } catch (\Exception $e) {
            // Log the failed communication
            CommunicationLog::create([
                'user_id' => $user->id,
                'type' => 'email',
                'subject' => 'Test Email from MNFursVolunteers',
                'message' => 'This is a test email from the MNFursVolunteers system.',
                'recipient_email' => $user->email,
                'status' => 'failed',
                'sent_by' => auth()->id(),
                'metadata' => [
                    'email_type' => 'test_email',
                    'error' => $e->getMessage(),
                ],
            ]);

            Log::error('Failed to send test email', [
                'user_id' => $user->id,
                'email' => $user->email,
                'error' => $e->getMessage(),
            ]);

            return redirect()->route('users.communications', $user->id)
                ->with('error', 'Failed to send test email: '.$e->getMessage());
        }
    }
}
