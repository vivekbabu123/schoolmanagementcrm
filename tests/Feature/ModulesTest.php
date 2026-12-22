<?php

use App\Enums\Role;
use App\Models\Institute;
use App\Models\Plan;
use App\Models\User;
use App\Support\Modules;
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

beforeEach(function () {
    Modules::flushCache();

    $this->plan   = Plan::where('name', 'Free')->first();
    $this->school = Institute::create([
        'name' => 'Raj Public School', 'type' => 'school', 'slug' => 'rps',
        'email' => 'office@rps.test', 'status' => 'active',
    ]);
    $this->admin = User::create([
        'institute_id' => $this->school->id, 'name' => 'Admin', 'email' => 'admin@rps.test', 'password' => 'secret123',
        'role' => Role::Admin->value, 'status' => 'active', 'email_verified_at' => now(),
    ]);
    $this->super = User::create([
        'name' => 'Owner', 'email' => 'owner@platform.test', 'password' => 'owner-pass1',
        'role' => Role::SuperAdmin->value, 'status' => 'active', 'email_verified_at' => now(),
    ]);
});

it('maps routes to their module and leaves core routes alone', function () {
    expect(Modules::forRoute('admin.fees.collect'))->toBe('fees')
        ->and(Modules::forRoute('student.quizzes.attempt'))->toBe('quizzes')
        ->and(Modules::forRoute('admin.users.index'))->toBeNull()
        ->and(Modules::forRoute('admin.dashboard'))->toBeNull();
});

it('includes every module when a plan has none listed', function () {
    $this->actingAs($this->admin)->get('/admin/fees')->assertOk();
});

it('blocks a module the plan leaves out and hides it from the menu', function () {
    $this->plan->update(['modules' => ['attendance', 'exams']]);

    $this->actingAs($this->admin)->get('/admin/fees')
        ->assertRedirect($this->admin->dashboardRoute())
        ->assertSessionHas('module_locked', fn ($m) => str_contains($m, 'Fees is not included in your plan'));

    $this->actingAs($this->admin)->get('/admin/dashboard')
        ->assertOk()
        ->assertDontSee(route('admin.fees.index'))
        ->assertSee(route('admin.attendance.index'));
});

it('lets a platform-wide switch turn a module off for every plan', function () {
    Modules::setDisabledGlobally(['salaries']);

    $this->actingAs($this->admin)->get('/admin/salaries')->assertRedirect($this->admin->dashboardRoute());
});

it('never blocks the superadmin', function () {
    Modules::setDisabledGlobally(Modules::keys());

    $this->actingAs($this->super)->get('/superadmin/plans')->assertOk();
});

it('saves the modules picked for a plan, and null when all are picked', function () {
    $this->actingAs($this->super)->post('/superadmin/plans', [
        'name' => 'Basic', 'modules' => ['fees', 'attendance'],
    ]);
    $this->actingAs($this->super)->post('/superadmin/plans', [
        'name' => 'Everything', 'modules' => Modules::keys(),
    ]);

    expect(Plan::where('name', 'Basic')->first()->modules)->toBe(['attendance', 'fees'])
        ->and(Plan::where('name', 'Everything')->first()->modules)->toBeNull();
});

it('lets the superadmin switch modules off platform-wide', function () {
    $on = array_values(array_diff(Modules::keys(), ['quizzes', 'reports']));

    $this->actingAs($this->super)->patch('/superadmin/plans/modules', ['enabled' => $on])
        ->assertRedirect();

    Modules::flushCache();
    expect(Modules::disabledGlobally())->toBe(['quizzes', 'reports']);
});
