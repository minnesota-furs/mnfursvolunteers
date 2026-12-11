<?php

use App\Models\Event;
use App\Models\User;

it('renders the dropdown script only once regardless of how many events are listed', function () {
    $admin = User::factory()->admin()->create([
        'onboarded_at' => now(),
        'permissions' => ['Manage Volunteer Events'],
    ]);
    Event::factory()->count(5)->create();

    $html = $this->actingAs($admin)
        ->get(route('admin.events.index', ['show_past' => 1]))
        ->assertOk()
        ->getContent();

    expect(substr_count($html, 'function openMenu('))->toBe(1)
        ->and(substr_count($html, 'function closeDropdown('))->toBe(1)
        ->and(substr_count($html, 'id="optDropdown'))->toBe(10);
});

it('does not apply a backdrop blur to the main content card', function () {
    $admin = User::factory()->admin()->create([
        'onboarded_at' => now(),
        'permissions' => ['Manage Volunteer Events'],
    ]);

    $this->actingAs($admin)
        ->get(route('admin.events.index'))
        ->assertOk()
        ->assertDontSee('backdrop-blur-md', false);
});

it('renders the main content card with a less transparent background', function () {
    $admin = User::factory()->admin()->create([
        'onboarded_at' => now(),
        'permissions' => ['Manage Volunteer Events'],
    ]);

    $this->actingAs($admin)
        ->get(route('admin.events.index'))
        ->assertOk()
        ->assertSee('bg-white dark:bg-slate-900 dark:bg-opacity-90', false)
        ->assertDontSee('dark:bg-opacity-75', false);
});
