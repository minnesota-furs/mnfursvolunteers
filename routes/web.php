<?php

use App\Http\Controllers\Admin\ConcatController;
use App\Http\Controllers\Admin\CustomFieldController;
use App\Http\Controllers\Admin\ElectionMilestoneController;
use App\Http\Controllers\Admin\EventCategoryController;
use App\Http\Controllers\Admin\EventController;
use App\Http\Controllers\Admin\EventHoursController;
use App\Http\Controllers\Admin\InviteCodeController;
use App\Http\Controllers\Admin\ManagerDashboardController;
use App\Http\Controllers\Admin\RecognitionController as AdminRecognitionController;
use App\Http\Controllers\Admin\ShiftController;
use App\Http\Controllers\Admin\ShiftTagReportController;
use App\Http\Controllers\Admin\TagController;
use App\Http\Controllers\Admin\VolunteerPerkController as AdminVolunteerPerkController;
use App\Http\Controllers\Admin\VolunteerPerkSetController as AdminVolunteerPerkSetController;
use App\Http\Controllers\AnnouncementController;
use App\Http\Controllers\CommandPaletteController;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\DepartmentController;
use App\Http\Controllers\DepartmentManagementController;
use App\Http\Controllers\DigitalStaffCheckInController;
use App\Http\Controllers\ElectionController;
use App\Http\Controllers\FiscalLedgerController;
use App\Http\Controllers\JobListingController;
use App\Http\Controllers\NoteController;
use App\Http\Controllers\NotificationsController;
use App\Http\Controllers\OAuthSetupController;
use App\Http\Controllers\OnboardingController;
use App\Http\Controllers\OneOffEventController;
use App\Http\Controllers\ProfileController;
use App\Http\Controllers\RecognitionController;
use App\Http\Controllers\ReportsController;
use App\Http\Controllers\SectorController;
use App\Http\Controllers\SettingsController;
use App\Http\Controllers\SetupWizardController;
use App\Http\Controllers\TelegramWebhookController;
use App\Http\Controllers\UserConcatController;
use App\Http\Controllers\UserController;
use App\Http\Controllers\UserImportWizardController;
use App\Http\Controllers\UserPermissionController;
use App\Http\Controllers\UserRelationshipController;
use App\Http\Controllers\Volunteer\CalendarController;
use App\Http\Controllers\Volunteer\ShiftSignupController;
use App\Http\Controllers\VolunteerEventController;
use App\Http\Controllers\VolunteerGuestController;
use App\Http\Controllers\VolunteerHoursController;
use App\Http\Controllers\VolunteerPerkController;
use App\Http\Controllers\VolunteerProfileController;
use Illuminate\Support\Facades\Route;

/*
|--------------------------------------------------------------------------
| Web Routes
|--------------------------------------------------------------------------
|
| Here is where you can register web routes for your application. These
| routes are loaded by the RouteServiceProvider and all of them will
| be assigned to the "web" middleware group. Make something great!
|
*/

Route::view('/', 'welcome')->middleware('public.site');
Route::view('/demo', 'demo')->name('demo');

// Setup wizard (only accessible if no users exist)
Route::get('/setup', [SetupWizardController::class, 'index'])->name('setup.index');
Route::post('/setup', [SetupWizardController::class, 'store'])->name('setup.store');

// Public job listings
Route::prefix('openings')->name('job-listings-public.')->middleware('public.site')->group(function () {
    Route::get('/', [JobListingController::class, 'guestIndex'])->name('index');
    Route::get('/{id}', [JobListingController::class, 'guestShow'])->name('show');
    Route::post('/{id}/apply', [JobListingController::class, 'submitApplication'])->name('apply');
});

// Public volunteer listings
Route::prefix('volunteering')->name('vol-listings-public.')->middleware('public.site')->group(function () {
    Route::get('/', [VolunteerGuestController::class, 'guestIndex'])->name('index');
    Route::get('/{event}', [VolunteerGuestController::class, 'guestShow'])->name('show');
    Route::get('/{event}/shift/{shift}', [VolunteerGuestController::class, 'guestShowShift'])->name('shift.show');
});

// Public hour submission (no auth required)
Route::prefix('submit-hours')->name('hours.public.')->group(function () {
    Route::get('/{token}', [VolunteerHoursController::class, 'showPublicForm'])->name('show');
    Route::post('/{token}', [VolunteerHoursController::class, 'storePublicHours'])->name('store');
});

// Public iCal calendar feed for volunteer shifts (token-protected, no auth required)
Route::get('/calendar/shifts/{token}', [CalendarController::class, 'feed'])->name('calendar.shifts');

// Public unsubscribe from election emails
Route::get('/unsubscribe-elections/{user}/{token}', [ProfileController::class, 'unsubscribeElections'])
    ->name('unsubscribe.elections');

// Public Telegram bot webhook (secret-protected, no auth required)
Route::post('/telegram/webhook/{secret}', [TelegramWebhookController::class, 'handle'])
    ->name('telegram.webhook');

// Public elections
Route::prefix('pub-elections')->name('elections-public.')->middleware('public.site')->group(function () {
    Route::get('/', [ElectionController::class, 'guestIndex'])->name('index');
    Route::get('/{election}', [ElectionController::class, 'guestShow'])->name('show');
});

// Dashboard (requires auth & verified)
Route::get('/dashboard', DashboardController::class)
    ->middleware(['auth', 'verified', 'onboarding.complete'])
    ->name('dashboard');

// Required fields (exempt from enforce.custom-fields to avoid redirect loops)
Route::middleware('auth')->group(function () {
    Route::get('/required-fields', [ProfileController::class, 'requiredFields'])->name('profile.required-fields');
    Route::post('/required-fields', [ProfileController::class, 'saveRequiredFields'])->name('profile.required-fields.save');
});

// First-time onboarding wizard (exempt from enforce.custom-fields & onboarding.complete to avoid redirect loops)
Route::middleware('auth')->prefix('onboarding')->name('onboarding.')->group(function () {
    Route::get('/', [OnboardingController::class, 'index'])->name('index');
    Route::post('/profile', [OnboardingController::class, 'updateProfile'])->name('profile');
    Route::post('/accessibility-needs', [OnboardingController::class, 'updateAccessibilityNeeds'])->name('accessibility-needs');
    Route::post('/timezone', [OnboardingController::class, 'updateTimezone'])->name('timezone');
    Route::post('/calendar', [OnboardingController::class, 'generateCalendar'])->name('calendar');
    Route::post('/link-telegram', [OnboardingController::class, 'linkTelegram'])->name('link-telegram');
    Route::get('/telegram-status', [OnboardingController::class, 'telegramStatus'])->name('telegram-status');
    Route::post('/finish', [OnboardingController::class, 'finish'])->name('finish');
});

// Dashboard actions
Route::post('/dashboard/dismiss-profile-notice', [DashboardController::class, 'dismissProfileNotice'])
    ->middleware(['auth', 'verified'])
    ->name('dashboard.dismiss-profile-notice');

// Notifications
Route::middleware('auth')->prefix('notifications')->name('notifications.')->group(function () {
    Route::get('/', [NotificationsController::class, 'index'])->name('index');
    Route::post('/read-all', [NotificationsController::class, 'markAllRead'])->name('mark-all-read');
    Route::post('/{id}/read', [NotificationsController::class, 'markRead'])->name('mark-read');
    Route::post('/{id}/unread', [NotificationsController::class, 'markUnread'])->name('mark-unread');
    Route::delete('/{id}', [NotificationsController::class, 'destroy'])->name('destroy');
});

// Authenticated routes
Route::middleware(['auth', 'onboarding.complete', 'enforce.custom-fields'])->group(function () {
    Route::get('/command-palette/search', CommandPaletteController::class)->name('command-palette.search');

    Route::middleware('can:manage-announcements')->group(function () {
        Route::resource('announcements', AnnouncementController::class)->except('show');
    });
    Route::get('announcements/{announcement}', [AnnouncementController::class, 'show'])->name('announcements.show');

    Route::prefix('profile')->name('profile.')->group(function () {
        Route::get('/', [ProfileController::class, 'edit'])->name('edit');
        Route::patch('/', [ProfileController::class, 'update'])->name('update');
        Route::patch('/accessibility-needs', [ProfileController::class, 'updateAccessibilityNeeds'])->name('accessibility-needs');
        Route::delete('/', [ProfileController::class, 'destroy'])->name('destroy');
        Route::post('/link-wordpress', [ProfileController::class, 'linkWordPress'])->name('link-wordpress');
        Route::delete('/unlink-wordpress', [ProfileController::class, 'unlinkWordPress'])->name('unlink-wordpress');
        Route::patch('/email-preferences', [ProfileController::class, 'updateEmailPreferences'])->name('email-preferences');
        Route::patch('/timezone', [ProfileController::class, 'updateTimezone'])->name('timezone');
        Route::post('/calendar-token', [CalendarController::class, 'regenerateToken'])->name('calendar-token');
        Route::post('/link-telegram', [ProfileController::class, 'linkTelegram'])->name('link-telegram');
        Route::delete('/unlink-telegram', [ProfileController::class, 'unlinkTelegram'])->name('unlink-telegram');
        Route::get('/telegram-status', [ProfileController::class, 'telegramStatus'])->name('telegram-status');
        Route::post('/link-concat', [ProfileController::class, 'linkConcat'])->name('link-concat');
        Route::delete('/unlink-concat', [ProfileController::class, 'unlinkConcat'])->name('unlink-concat');
        Route::delete('/oauth-clients/{client}', [ProfileController::class, 'revokeOAuthClient'])->name('revoke-oauth-client');
    });

    // Recognition & Awards
    Route::prefix('recognition')->name('recognition.')->group(function () {
        Route::get('/my-recognitions', [RecognitionController::class, 'myRecognitions'])->name('my-recognitions');
        Route::get('/user/{user}', [RecognitionController::class, 'showUserRecognitions'])->name('user-recognitions');
    });

    // Simple Volunteer Events
    Route::prefix('simple-volunteer-events')->name('simple-volunteer-events.')->group(function () {
        Route::get('/', [OneOffEventController::class, 'index'])->name('index');
        Route::get('/archived', [OneOffEventController::class, 'archived'])->middleware('can:manage-events')->name('archived');
        Route::get('/create', [OneOffEventController::class, 'create'])->middleware('can:manage-events')->name('create');
        Route::post('/', [OneOffEventController::class, 'store'])->middleware('can:manage-events')->name('store');
        Route::get('/scanner', [OneOffEventController::class, 'scanner'])->middleware('can:manage-events')->name('scanner');
        Route::get('/scanner/lookup', [OneOffEventController::class, 'scannerLookup'])->middleware('can:manage-events')->name('scanner.lookup');
        Route::get('/{oneOffEvent}', [OneOffEventController::class, 'show'])->name('show');
        Route::get('/{oneOffEvent}/edit', [OneOffEventController::class, 'edit'])->middleware('can:manage-events')->name('edit');
        Route::put('/{oneOffEvent}', [OneOffEventController::class, 'update'])->middleware('can:manage-events')->name('update');
        Route::post('/{oneOffEvent}/duplicate', [OneOffEventController::class, 'duplicate'])->middleware('can:manage-events')->name('duplicate');
        Route::delete('/{oneOffEvent}', [OneOffEventController::class, 'destroy'])->middleware('can:manage-events')->name('destroy');
        Route::get('/{oneOffEvent}/check-ins', [OneOffEventController::class, 'checkIns'])->middleware('can:manage-events')->name('check-ins');
        Route::post('/{oneOffEvent}/check-ins/credit-all', [OneOffEventController::class, 'creditAllHours'])->middleware('can:manage-events')->name('check-ins.credit-all');
        Route::post('/{oneOffEvent}/check-ins/{checkIn}/credit', [OneOffEventController::class, 'manualCreditHours'])->middleware('can:manage-events')->name('check-ins.credit');
        Route::delete('/{oneOffEvent}/check-ins/{checkIn}', [OneOffEventController::class, 'destroyCheckIn'])->middleware('can:manage-events')->name('check-ins.destroy');
        Route::post('/{oneOffEvent}/check-in', [OneOffEventController::class, 'checkIn'])->name('check-in');
        Route::patch('/{oneOffEvent}/reminders', [OneOffEventController::class, 'updateReminders'])->name('reminders');
        Route::post('/{oneOffEvent}/staff-check-in', [OneOffEventController::class, 'staffCheckIn'])->middleware('can:manage-events')->name('staff-check-in');
        Route::get('/{oneOffEvent}/rsvps', [OneOffEventController::class, 'rsvps'])->middleware('can:manage-events')->name('rsvps');
        Route::delete('/{oneOffEvent}/rsvps/{rsvp}', [OneOffEventController::class, 'destroyRsvp'])->middleware('can:manage-events')->name('rsvps.destroy');
        Route::post('/{oneOffEvent}/rsvp', [OneOffEventController::class, 'rsvp'])->name('rsvp');
        Route::delete('/{oneOffEvent}/rsvp', [OneOffEventController::class, 'cancelRsvp'])->name('rsvp.cancel');
        Route::patch('/{oneOffEvent}/rsvp/reminders', [OneOffEventController::class, 'updateRsvpReminders'])->name('rsvp.reminders');
    });

    // Users
    Route::middleware(['can:manage-users'])->group(function () {
        // Import wizard
        Route::get('/users/import', [UserImportWizardController::class, 'step1'])->name('users.import');
        Route::post('/users/import/upload', [UserImportWizardController::class, 'upload'])->name('users.import.upload');
        Route::get('/users/import/map', [UserImportWizardController::class, 'map'])->name('users.import.map');
        Route::post('/users/import/map', [UserImportWizardController::class, 'storeMapping'])->name('users.import.store-mapping');
        Route::get('/users/import/hours', [UserImportWizardController::class, 'hoursConfig'])->name('users.import.hours');
        Route::post('/users/import/hours', [UserImportWizardController::class, 'storeHoursConfig'])->name('users.import.store-hours');
        Route::get('/users/import/confirm', [UserImportWizardController::class, 'confirm'])->name('users.import.confirm');
        Route::post('/users/import/execute', [UserImportWizardController::class, 'execute'])->name('users.import.execute');
        Route::get('/users/import/results', [UserImportWizardController::class, 'results'])->name('users.import.results');
        Route::get('/users/import/results/download', [UserImportWizardController::class, 'downloadFailed'])->name('users.import.results.download');
        Route::get('/users/export', [UserController::class, 'export'])->name('users.export');
        Route::post('/users/{id}/restore', [UserController::class, 'restore'])->middleware('isAdmin')->name('users.restore');
        Route::delete('/users/{id}/nuke', [UserController::class, 'nuke'])->middleware('isAdmin')->name('users.nuke');
    });

    Route::resource('users', UserController::class)->only(['create', 'edit', 'store', 'destroy', 'update'])->middleware(['can:manage-users']);
    Route::resource('users', UserController::class)->only(['index', 'show']);
    Route::post('/users/{id}/reset-password', [UserController::class, 'resetPassword'])->middleware(['can:manage-users'])->name('users.reset-password');
    Route::get('/users/{user}/timeline', [UserController::class, 'timeline'])->name('users.timeline');
    Route::get('/users/{user}/communications', [UserController::class, 'communications'])->name('users.communications');
    Route::post('/users/{user}/send-test-email', [UserController::class, 'sendTestEmail'])->name('users.send-test-email');
    Route::get('/users/{user}/permissions', [UserPermissionController::class, 'edit'])->middleware('isAdmin')->name('users.permissions.edit');
    Route::post('/users/{user}/permissions', [UserPermissionController::class, 'update'])->middleware('isAdmin')->name('users.permissions.update');

    // Manual ConCat account association
    Route::middleware(['can:manage-users'])->group(function () {
        Route::post('/users/{user}/concat/search', [UserConcatController::class, 'search'])->name('users.concat.search');
        Route::post('/users/{user}/concat/link', [UserConcatController::class, 'link'])->name('users.concat.link');
        Route::delete('/users/{user}/concat', [UserConcatController::class, 'unlink'])->name('users.concat.unlink');
    });

    // User Notes
    Route::prefix('users/{user}/notes')->name('users.notes.')->group(function () {
        Route::get('/', [NoteController::class, 'index'])->name('index');
        Route::middleware(['can:manage-user-notes'])->group(function () {
            Route::get('/create', [NoteController::class, 'create'])->name('create');
            Route::post('/', [NoteController::class, 'store'])->name('store');
        });
        Route::put('/{note}', [NoteController::class, 'update'])->name('update');
        Route::delete('/{note}', [NoteController::class, 'destroy'])->name('destroy');
        Route::post('/{note}/comments', [NoteController::class, 'storeComment'])->name('comments.store');
        Route::delete('/{note}/comments/{comment}', [NoteController::class, 'destroyComment'])->name('comments.destroy');
    });

    // Admin User Management
    Route::prefix('admin')->name('admin.')->group(function () {
        Route::get('/users/search', [UserController::class, 'search'])->name('users.search');
    });

    Route::middleware(['can:manage-users'])->prefix('admin')->name('admin.')->group(function () {
        // Bulk operations
        Route::post('/users/bulk-log-hours', [App\Http\Controllers\Admin\UserController::class, 'bulkLogHours'])->name('users.bulk-log-hours');
        Route::post('/users/bulk-add-tags', [App\Http\Controllers\Admin\UserController::class, 'bulkAddTags'])->name('users.bulk-add-tags');
        Route::post('/users/bulk-remove-tags', [App\Http\Controllers\Admin\UserController::class, 'bulkRemoveTags'])->name('users.bulk-remove-tags');
        Route::post('/users/bulk-assign-department', [App\Http\Controllers\Admin\UserController::class, 'bulkAssignDepartment'])->name('users.bulk-assign-department');
        Route::post('/users/merge', [App\Http\Controllers\Admin\UserController::class, 'merge'])->name('users.merge');
    });

    // Org chart views
    Route::get('/org-chart', [UserController::class, 'orgChart'])->name('orgchart');
    Route::get('/org-chart-visual', [UserController::class, 'orgChartVisual'])->name('orgchart-visual');

    // Application Settings
    Route::middleware('isAdmin')->prefix('settings')->name('settings.')->group(function () {
        Route::get('/', [SettingsController::class, 'index'])->name('index');
        Route::put('/', [SettingsController::class, 'update'])->name('update');
        Route::delete('/reset-logo', [SettingsController::class, 'resetLogo'])->name('reset-logo');
        Route::delete('/telegram-disconnect', [SettingsController::class, 'disconnectTelegram'])->name('telegram-disconnect');
        Route::delete('/concat-disconnect', [SettingsController::class, 'disconnectConcat'])->name('concat-disconnect');
        Route::delete('/reset-favicon', [SettingsController::class, 'resetFavicon'])->name('reset-favicon');

        Route::view('/api-docs', 'settings.api-docs')->name('api-docs');

        Route::get('/oauth-setup', [OAuthSetupController::class, 'index'])->name('oauth-setup');
        Route::post('/oauth-setup', [OAuthSetupController::class, 'store'])->name('oauth-setup.store');
        Route::delete('/oauth-setup/{client}', [OAuthSetupController::class, 'destroy'])->name('oauth-setup.destroy');
        Route::delete('/oauth-setup/{client}/tokens', [OAuthSetupController::class, 'revokeTokens'])->name('oauth-setup.revoke-tokens');
        Route::post('/oauth-setup/{client}/regenerate-secret', [OAuthSetupController::class, 'regenerateSecret'])->name('oauth-setup.regenerate-secret');
    });

    // Tag Management (nested under settings)
    Route::middleware(['isAdmin', 'feature:user_tags'])->prefix('settings')->name('admin.')->group(function () {
        Route::resource('tags', TagController::class);
        Route::get('tags/{tag}/emails', [TagController::class, 'emails'])->name('tags.emails');
    });

    // Invite Codes Management (nested under settings)
    Route::middleware('isAdmin')->prefix('settings')->name('admin.')->group(function () {
        Route::resource('invite-codes', InviteCodeController::class);
        Route::post('invite-codes/{inviteCode}/regenerate', [InviteCodeController::class, 'regenerate'])->name('invite-codes.regenerate');
    });

    // Custom Fields Management (nested under settings)
    Route::middleware('isAdmin')->prefix('settings')->name('admin.')->group(function () {
        Route::resource('custom-fields', CustomFieldController::class);
        Route::post('custom-fields/reorder', [CustomFieldController::class, 'reorder'])->name('custom-fields.reorder');
        Route::get('custom-fields-preview', [CustomFieldController::class, 'previewForceSet'])->name('custom-fields.preview-force-set');
    });

    // ConCat Integration Management (nested under settings)
    Route::middleware('isAdmin')->prefix('settings')->name('admin.')->group(function () {
        Route::get('concat', [ConcatController::class, 'index'])->name('concat.index');
        Route::put('concat', [ConcatController::class, 'update'])->name('concat.update');
        Route::post('concat/sync', [ConcatController::class, 'sync'])->name('concat.sync');
    });

    // Reports
    Route::prefix('report')->name('report.')->middleware('can:view-reports')->group(function () {
        Route::get('/staff-check-in', [ReportsController::class, 'staffCheckInExperience'])->name('staffCheckIn');
        Route::get('/staff-check-in/paper', [ReportsController::class, 'staffCheckIn'])->name('staffCheckIn.paper');
        Route::get('/staff-check-in/print', [ReportsController::class, 'staffCheckInPrint'])->name('staffCheckIn.print');
        Route::prefix('/staff-check-in/digital')->name('staffCheckIn.digital.')->controller(DigitalStaffCheckInController::class)->group(function () {
            Route::get('/', 'index')->name('index');
            Route::get('/create', 'create')->name('create');
            Route::post('/', 'store')->name('store');
            Route::get('/{staffCheckInSession}/edit', 'edit')->name('edit');
            Route::put('/{staffCheckInSession}', 'update')->name('update');
            Route::get('/{staffCheckInSession}', 'show')->name('show');
            Route::get('/{staffCheckInSession}/staff/{user}', 'staff')->name('staff');
            Route::put('/{staffCheckInSession}/staff/{user}', 'complete')->name('complete');
        });
        Route::get('/users-without-departments', [ReportsController::class, 'usersWithoutDepartments'])->name('usersWithoutDepartments');
        Route::get('/users-without-hours', [ReportsController::class, 'usersWithoutHoursThisPeriod'])->name('usersWithoutHoursThisPeriod');
        Route::get('/event-shift-hours', [ReportsController::class, 'eventShiftHoursReport'])->name('eventShiftHours');
        Route::get('/event-shift-hours/export', [ReportsController::class, 'eventShiftHoursExportCsv'])->name('eventShiftHours.export');
        Route::get('/volunteer-relationships', [ReportsController::class, 'volunteerRelationships'])->name('volunteerRelationships');
        Route::delete('/volunteer-relationships/{relationship}', [ReportsController::class, 'destroyRelationship'])->name('volunteerRelationships.destroy');
        Route::get('/no-shows', [ReportsController::class, 'noShows'])->name('noShows');
        Route::get('/new-signups-no-shifts', [ReportsController::class, 'newSignupsWithNoShifts'])->name('newSignupsWithNoShifts');
        Route::get('/departments-without-head', [ReportsController::class, 'departmentsWithoutHead'])->name('departmentsWithoutHead');
        Route::get('/custom-fields', [ReportsController::class, 'customFields'])->name('customFields');
        Route::get('/custom-fields/export', [ReportsController::class, 'customFieldsExportCsv'])->name('customFields.export');
        Route::get('/volunteers-with-multiple-departments', [ReportsController::class, 'volunteersWithMultipleDepartments'])->name('volunteersWithMultipleDepartments');
        Route::get('/department-membership', [ReportsController::class, 'departmentMembership'])->name('departmentMembership');
        Route::get('/staff-concat', [ReportsController::class, 'staffConcat'])->name('staffConcat');
        Route::get('/staff-concat/unlinked', [ReportsController::class, 'staffConcatUnlinked'])->name('staffConcat.unlinked');
        Route::get('/staff-concat/unlinked/export', [ReportsController::class, 'staffConcatUnlinkedExportCsv'])->name('staffConcat.unlinked.export');
        Route::get('/staff-concat/with-registration', [ReportsController::class, 'staffConcatWithRegistration'])->name('staffConcat.withRegistration');
        Route::get('/staff-concat/with-registration/export', [ReportsController::class, 'staffConcatWithRegistrationExportCsv'])->name('staffConcat.withRegistration.export');
        Route::get('/staff-concat/without-registration', [ReportsController::class, 'staffConcatWithoutRegistration'])->name('staffConcat.withoutRegistration');
        Route::get('/staff-concat/without-registration/export', [ReportsController::class, 'staffConcatWithoutRegistrationExportCsv'])->name('staffConcat.withoutRegistration.export');
    });

    // Departments
    Route::get('/departments-by-sector', [DepartmentController::class, 'getDepartmentsBySector'])->name('get-departments-by-sector');
    Route::get('/departments/{department}/manage', [DepartmentManagementController::class, 'show'])->name('departments.manage');
    Route::get('/departments/{department}/staff-export', [DepartmentManagementController::class, 'export'])->name('departments.staff-export');
    Route::get('/departments/{department}/staffing-rosters/create', [DepartmentManagementController::class, 'createRoster'])->name('departments.staffing-rosters.create');
    Route::post('/departments/{department}/staffing-rosters', [DepartmentManagementController::class, 'storeRoster'])->name('departments.staffing-rosters.store');
    Route::get('/departments/{id}/delete', [DepartmentController::class, 'delete'])->middleware('isAdmin')->name('departments.delete_confirm');

    Route::resource('departments', DepartmentController::class)->only(['create', 'edit', 'store', 'destroy', 'update'])->middleware(['isAdmin']);
    Route::resource('departments', DepartmentController::class)->only(['index', 'show']);

    // Sectors & Ledger
    Route::middleware('isAdmin')->group(function () {
        // Sectors
        Route::get('/sectors/{id}/delete', [SectorController::class, 'delete'])->name('sectors.delete_confirm');
        Route::resource('sectors', SectorController::class);
        // Ledger
        Route::get('/ledgers/{id}/export-csv', [FiscalLedgerController::class, 'exportCsv'])->name('ledgers.export-csv');
        Route::get('/ledger/{id}/delete', [FiscalLedgerController::class, 'delete'])->name('ledger.delete_confirm');
        Route::resource('ledger', FiscalLedgerController::class);
    });

    // Volunteer Hours
    Route::get('/hours/create/{user?}', [VolunteerHoursController::class, 'create'])->name('hours.create');
    Route::post('/hours/generate-token/{user}', [VolunteerHoursController::class, 'generateSubmissionToken'])->name('hours.generate-token');
    Route::resource('hours', VolunteerHoursController::class)->except(['create']);

    // Joblistings
    Route::middleware('can:manage-job-listings')->group(function () {
        Route::resource('job-listings', JobListingController::class)->only(['create', 'edit', 'store', 'destroy', 'update']);
        Route::post('/job-listings/{id}/restore', [JobListingController::class, 'restore'])->name('job-listings.restore');
    });
    Route::resource('job-listings', JobListingController::class)->only(['index', 'show']);

    // Authenticated User Applications
    Route::middleware('auth')->group(function () {
        Route::get('/job-listings/{jobListing}/apply', [JobListingController::class, 'showApplyForm'])->name('job-listings.apply');
        Route::post('/job-listings/{jobListing}/apply', [JobListingController::class, 'submitAuthenticatedApplication'])->name('job-listings.apply.submit');
    });

    // Job Applications
    Route::middleware('can:manage-staff-applications')->prefix('job-listings/applicants')->group(function () {
        Route::get('/all', [JobListingController::class, 'applicantsList'])->name('job-listings.applicants');
        Route::get('/create', [JobListingController::class, 'createApplication'])->name('job-listings.applicants.create');
        Route::post('/', [JobListingController::class, 'storeManualApplication'])->name('job-listings.applicants.store');
        Route::get('/{application}', [JobListingController::class, 'showApplication'])->name('job-listings.applicants.show');
        Route::patch('/{application}', [JobListingController::class, 'updateApplicationStatus'])->name('job-listings.applicants.update');
        Route::post('/{application}/claim', [JobListingController::class, 'claimApplication'])->name('job-listings.applicants.claim');
        Route::delete('/{application}/unclaim', [JobListingController::class, 'unclaimApplication'])->name('job-listings.applicants.unclaim');
        Route::post('/{application}/comments', [JobListingController::class, 'storeComment'])->name('job-listings.applicants.comments.store');
        Route::delete('/{application}', [JobListingController::class, 'deleteApplication'])->name('job-listings.applicants.delete');
    });

    // Recognition & Awards - Admin Management
    Route::middleware('can:manage-recognition')->prefix('admin')->name('admin.')->group(function () {
        Route::resource('recognitions', AdminRecognitionController::class);
    });

    // Volunteer Perks - Admin CRUD
    Route::middleware(['can:manage-volunteer-perks', 'feature:perk_tracking'])->prefix('admin')->name('admin.')->group(function () {
        Route::resource('perk-sets', AdminVolunteerPerkSetController::class);
        Route::get('perk-sets/{perkSet}/awards', [AdminVolunteerPerkSetController::class, 'awards'])->name('perk-sets.awards');
        Route::resource('perks', AdminVolunteerPerkController::class);
        Route::get('perks/{perk}/redemptions', [AdminVolunteerPerkController::class, 'redemptions'])->name('perks.redemptions');
        Route::delete('perks/{perk}/redemptions/{redemption}', [AdminVolunteerPerkController::class, 'resetRedemption'])->name('perks.redemptions.reset');
    });

    // Volunteer Perks - User Progress Views
    Route::middleware('feature:perk_tracking')->group(function () {
        Route::get('/volunteer/perks', [VolunteerPerkController::class, 'index'])->name('volunteer.perks.index');
        Route::get('/volunteer/perks/history', [VolunteerPerkController::class, 'history'])->name('volunteer.perks.history');
        Route::post('/volunteer/perks/{perk}/redeem', [VolunteerPerkController::class, 'redeem'])->name('volunteer.perks.redeem');
    });

    // Volunteer Events
    Route::middleware('can:manage-volunteer-events')->prefix('admin')->name('admin.')->group(function () {
        Route::get('/shift-tag-report', [ShiftTagReportController::class, 'crossEventReport'])->name('shift-tag-report');
        Route::get('/manager-dashboard', [ManagerDashboardController::class, 'index'])->name('manager-dashboard');
        Route::resource('events', EventController::class)->only(['index', 'create', 'store']);
    });

    Route::prefix('admin')->name('admin.')->group(function () {
        Route::get('/events/{event}/edit', [EventController::class, 'edit'])->middleware('can:update,event')->name('events.edit');
        Route::put('/events/{event}', [EventController::class, 'update'])->middleware('can:update,event')->name('events.update');
        Route::delete('/events/{event}', [EventController::class, 'destroy'])->middleware('can:delete,event')->name('events.destroy');

        Route::middleware('can:update,event')->group(function () {
            Route::get('/events/{event}/shift-tag-report', [ShiftTagReportController::class, 'eventReport'])->name('events.shift-tag-report');
            Route::get('events/{event}/shifts/create-series', [ShiftController::class, 'createSeries'])->name('events.shifts.create-series');
            Route::post('events/{event}/shifts/store-series', [ShiftController::class, 'storeSeries'])->name('events.shifts.store-series');
            Route::post('events/{event}/shifts/undo-series/{auditLog}', [ShiftController::class, 'undoSeries'])->name('events.shifts.undo-series');
            Route::post('events/{event}/shifts/dismiss-series/{auditLog}', [ShiftController::class, 'dismissSeries'])->name('events.shifts.dismiss-series');
            Route::post('events/{event}/shifts/import', [ShiftController::class, 'importCsv'])->name('events.shifts.import');
            Route::delete('events/{event}/shifts/bulk-destroy', [ShiftController::class, 'bulkDestroy'])->name('events.shifts.bulk-destroy');
            Route::patch('events/{event}/shifts/bulk-update', [ShiftController::class, 'bulkUpdate'])->name('events.shifts.bulk-update');
            Route::resource('events.shifts', ShiftController::class)->except(['show'])->scoped();
            Route::resource('events.categories', EventCategoryController::class)->except(['show'])->scoped();
            Route::post('events/{event}/shifts/{shift}/duplicate', [ShiftController::class, 'duplicate'])->scopeBindings()->name('events.shifts.duplicate');
            Route::post('events/{event}/shifts/{shift}/advanced-duplicate', [ShiftController::class, 'advancedDuplicate'])->scopeBindings()->name('events.shifts.advanced-duplicate');
            Route::delete('events/{event}/shifts/{shift}/remove-volunteer/{user}', [ShiftController::class, 'removeVolunteer'])->scopeBindings()->name('events.shifts.remove-volunteer');
            Route::post('events/{event}/shifts/{shift}/add-volunteer/{user}', [ShiftController::class, 'addVolunteer'])->name('events.shifts.add-volunteer');
            Route::patch('events/{event}/shifts/{shift}/no-show/{user}', [ShiftController::class, 'setNoShow'])->scopeBindings()->name('events.shifts.no-show');
            Route::post('events/{event}/advanced-duplicate', [EventController::class, 'advancedDuplicate'])->name('events.advanced-duplicate');
            Route::get('/events/{event}/volunteers', [EventController::class, 'volunteerList'])->name('events.volunteers');
            Route::get('/events/{event}/hours', [EventHoursController::class, 'index'])->name('events.hours');
            Route::post('/events/{event}/hours/credit', [EventHoursController::class, 'credit'])->name('events.hours.credit');
            Route::get('/events/{event}/allShifts', [EventController::class, 'indexWithShifts'])->name('events.allShifts');
            Route::get('/events/{event}/allShifts/print', [EventController::class, 'indexWithShiftsPrint'])->name('events.allShifts.print');
            Route::get('/events/{event}/manager-dashboard', [EventController::class, 'managerDashboard'])->name('events.manager-dashboard');
            Route::get('/events/{event}/agenda', [EventController::class, 'agenda'])->name('events.agenda');
            Route::get('/events/{event}/log', [EventController::class, 'log'])->name('events.log');
            Route::get('/events/{event}/api', [EventController::class, 'api'])->name('events.api');
            Route::get('/events/{event}/editors', [EventController::class, 'editors'])->name('events.editors');
            Route::post('/events/{event}/editors', [EventController::class, 'addEditor'])->name('events.editors.add');
            Route::delete('/events/{event}/editors/{user}', [EventController::class, 'removeEditor'])->name('events.editors.remove');
        });
    });

    Route::prefix('volunteer')->name('volunteer.')->group(function () {
        Route::get('events', [VolunteerEventController::class, 'index'])->name('events.index');
        Route::get('events/my-shifts', [VolunteerEventController::class, 'myShiftsAll'])->name('events.my-shifts-all');
        Route::get('events/{event}', [VolunteerEventController::class, 'show'])->name('events.show');
        Route::get('events/{event}/shifts/{shift}', [VolunteerEventController::class, 'showShift'])->name('shifts.show');
        Route::get('events/{event}/my-shifts', [VolunteerEventController::class, 'myShifts'])->name('events.my-shifts');
        Route::get('events/{event}/faq', [VolunteerEventController::class, 'faq'])->name('events.faq');
    });

    // Volunteer Profiles
    Route::middleware('feature:volunteer_profiles')->group(function () {
        Route::get('/users/{user}/profile', [VolunteerProfileController::class, 'show'])->name('users.profile.show');
    });

    // Volunteer Relationships (Favorite & Avoid)
    Route::middleware('feature:volunteer_relationships')->group(function () {
        Route::post('/users/{user}/relationship', [UserRelationshipController::class, 'toggle'])->name('users.relationship.toggle');
        Route::get('/my-relationships', [UserRelationshipController::class, 'index'])->name('relationships.index');
    });

    // Shift Signups
    Route::post('/shifts/{shift}/quick-add', [ShiftSignupController::class, 'storeByVolCode'])->name('shifts.quick-add');
    Route::post('/shifts/{shift}/signup', [ShiftSignupController::class, 'store'])->name('shifts.signup');
    Route::delete('/shifts/{shift}/signup', [ShiftSignupController::class, 'destroy'])->name('shifts.cancel');

    // Board Elections - Admin Management
    Route::middleware('can:manage-elections')->prefix('admin')->name('admin.')->group(function () {
        Route::resource('elections', App\Http\Controllers\Admin\ElectionController::class);
        Route::resource('elections.milestones', ElectionMilestoneController::class)
            ->only(['index', 'store', 'update', 'destroy'])
            ->scoped();
        Route::get('elections/{election}/candidates', [App\Http\Controllers\Admin\ElectionController::class, 'candidates'])->name('elections.candidates');
        Route::get('elections/{election}/candidates/create', [App\Http\Controllers\Admin\ElectionController::class, 'createCandidate'])->name('elections.candidates.create');
        Route::post('elections/{election}/candidates', [App\Http\Controllers\Admin\ElectionController::class, 'storeCandidate'])->name('elections.candidates.store');
        Route::get('elections/{election}/candidates/{candidate}/edit', [App\Http\Controllers\Admin\ElectionController::class, 'editCandidate'])->name('elections.candidates.edit');
        Route::put('elections/{election}/candidates/{candidate}', [App\Http\Controllers\Admin\ElectionController::class, 'updateCandidate'])->name('elections.candidates.update');
        Route::post('elections/{election}/candidates/{candidate}/approve', [App\Http\Controllers\Admin\ElectionController::class, 'approveCandidate'])->name('elections.candidates.approve');
        Route::post('elections/{election}/candidates/{candidate}/reject', [App\Http\Controllers\Admin\ElectionController::class, 'rejectCandidate'])->name('elections.candidates.reject');
        Route::delete('elections/{election}/candidates/{candidate}', [App\Http\Controllers\Admin\ElectionController::class, 'removeCandidate'])->name('elections.candidates.destroy');
        Route::get('elections/{election}/voters', [App\Http\Controllers\Admin\ElectionController::class, 'voters'])->name('elections.voters');
        Route::get('elections/{election}/eligible-voters', [App\Http\Controllers\Admin\ElectionController::class, 'eligibleVoters'])->name('elections.eligible-voters');
        Route::post('elections/{election}/send-reminders', [App\Http\Controllers\Admin\ElectionController::class, 'sendVotingReminders'])->name('elections.send-reminders');
        Route::get('elections/{election}/results', [App\Http\Controllers\Admin\ElectionController::class, 'results'])->name('elections.results');
        Route::get('elections/{election}/export-voter-turnout', [App\Http\Controllers\Admin\ElectionController::class, 'exportVoterTurnout'])->name('elections.export-voter-turnout');
        Route::get('elections/{election}/export-results-image', [App\Http\Controllers\Admin\ElectionController::class, 'exportResultsImage'])->name('elections.export-results-image');
    });

    // Board Elections - Public Voting
    Route::prefix('elections')->name('elections.')->group(function () {
        Route::get('/', [ElectionController::class, 'index'])->name('index');
        Route::get('/{election}', [ElectionController::class, 'show'])->name('show');
        Route::get('/{election}/results', [ElectionController::class, 'results'])->name('results');
        Route::post('/{election}/vote', [ElectionController::class, 'vote'])->name('vote');
        Route::get('/{election}/nominate', [ElectionController::class, 'nominate'])->name('nominate');
        Route::post('/{election}/nominate', [ElectionController::class, 'storeNomination'])->name('nominate.store');
    });
});

if (app()->environment(['local', 'testing'])) {
    Route::get('/test-419', fn () => abort(419));
}

require __DIR__.'/auth.php';
