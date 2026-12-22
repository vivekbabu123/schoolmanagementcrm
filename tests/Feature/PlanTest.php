<?php

use App\Enums\Role;
use App\Models\Institute;
use App\Models\Plan;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;

uses(RefreshDatabase::class);

beforeEach(function () {
    // The migration seeds Free (30 students / 5 staff / 90 days, default) and Premium.
    $this->free    = Plan::where('name', 'Free')->first();
    $this->premium = Plan::where('name', 'Premium')->first();

    $this->school = Institute::create([
        'name' => 'Raj Public School', 'type' => 'school', 'slug' => 'rps',
        'email' => 'office@rps.test', 'status' => 'active',
    ]);
    $this->admin = planUser($this->school, Role::Admin, ['email' => 'admin@rps.test']);
});

function planUser(Institute $school, Role $role, array $attrs = []): User
{
    return User::create(array_merge([
        'institute_id' => $school->id, 'name' => ucfirst($role->value), 'password' => 'secret123',
        'role' => $role->value, 'status' => 'active', 'email_verified_at' => now(),
    ], $attrs));
}

function fillUp(Institute $school, Role $role, int $n): void
{
    for ($i = 0; $i < $n; $i++) {
        planUser($school, $role);
    }
}

function addUser($test, Role $role)
{
    return $test->actingAs($test->admin)->post('/admin/users', [
        'name' => 'New '.$role->value, 'password' => 'welcome123', 'role' => $role->value,
    ]);
}

it('puts new institutes on the default Free plan', function () {
    expect($this->school->plan_id)->toBe($this->free->id);
});

it('blocks the 31st student on the Free plan', function () {
    fillUp($this->school, Role::Student, 30);

    addUser($this, Role::Student)->assertSessionHasErrors('role');

    expect($this->school->studentCount())->toBe(30);
});

it('counts teachers and employees together as staff', function () {
    fillUp($this->school, Role::Teacher, 3);
    fillUp($this->school, Role::Employee, 2);

    addUser($this, Role::Teacher)->assertSessionHasErrors('role');
    addUser($this, Role::Employee)->assertSessionHasErrors('role');
});

it('never counts parents', function () {
    fillUp($this->school, Role::Guardian, 40);

    addUser($this, Role::Guardian)->assertSessionHasNoErrors();
    expect($this->school->remainingSlots(Role::Student))->toBe(30);
});

it('lets a Premium institute add without limit', function () {
    $this->school->update(['plan_id' => $this->premium->id]);
    fillUp($this->school, Role::Student, 30);

    addUser($this, Role::Student)->assertSessionHasNoErrors();
});

it('imports only up to the plan limit and reports the rest', function () {
    fillUp($this->school, Role::Student, 28);

    $csv = "name,email,role,password\n"
        ."A,,student,pass12345\nB,,student,pass12345\nC,,student,pass12345\nD,,parent,pass12345\n";
    $file = UploadedFile::fake()->createWithContent('users.csv', $csv);

    $this->actingAs($this->admin)->post('/admin/users/import', ['file' => $file])
        ->assertSessionHas('success', fn ($msg) => str_contains($msg, '3 user(s) imported') && str_contains($msg, '1 row(s) not added'));

    expect($this->school->studentCount())->toBe(30);
});

it('locks every institute user out once the plan has expired', function () {
    $this->school->update(['plan_expires_at' => now()->subDay()->toDateString()]);
    $teacher = planUser($this->school, Role::Teacher);

    $this->actingAs($this->admin)->get('/admin/dashboard')->assertRedirect(route('plan.expired'));
    $this->actingAs($teacher)->get('/teacher/dashboard')->assertRedirect(route('plan.expired'));
    $this->actingAs($this->admin)->get('/plan-expired')->assertOk()->assertSee('Your plan has expired');
    $this->actingAs($teacher)->get('/plan-expired')->assertOk()->assertSee('temporarily unavailable');
});

it('still lets an expired user sign out', function () {
    $this->school->update(['plan_expires_at' => now()->subDay()->toDateString()]);

    $this->actingAs($this->admin)->post('/logout')->assertRedirect(route('login'));
    $this->assertGuest();
});

it('keeps the plan usable through its last day', function () {
    $this->school->update(['plan_expires_at' => now()->toDateString()]);

    $this->actingAs($this->admin)->get('/admin/dashboard')->assertOk();
});

it('never locks the superadmin', function () {
    $this->school->update(['plan_expires_at' => now()->subDay()->toDateString()]);
    $super = User::create([
        'name' => 'Owner', 'email' => 'owner@platform.test', 'password' => 'owner-pass1',
        'role' => Role::SuperAdmin->value, 'status' => 'active', 'email_verified_at' => now(),
    ]);

    $this->actingAs($super)->get('/superadmin/institutes')->assertOk();
});

it('starts the trial clock when the superadmin approves', function () {
    $pending = Institute::create([
        'name' => 'New School', 'type' => 'school', 'slug' => 'new', 'email' => 'new@school.test', 'status' => 'pending',
    ]);
    $super = User::create([
        'name' => 'Owner', 'email' => 'owner@platform.test', 'password' => 'owner-pass1',
        'role' => Role::SuperAdmin->value, 'status' => 'active', 'email_verified_at' => now(),
    ]);

    expect($pending->plan_expires_at)->toBeNull();

    $this->actingAs($super)->post("/superadmin/institutes/{$pending->id}/approve");

    expect($pending->fresh()->plan_expires_at->toDateString())->toBe(now()->addDays(90)->toDateString());
});

it('lets the superadmin renew an expired institute, unlocking it', function () {
    $this->school->update(['plan_expires_at' => now()->subDay()->toDateString()]);
    $super = User::create([
        'name' => 'Owner', 'email' => 'owner@platform.test', 'password' => 'owner-pass1',
        'role' => Role::SuperAdmin->value, 'status' => 'active', 'email_verified_at' => now(),
    ]);

    $this->actingAs($super)->patch("/superadmin/institutes/{$this->school->id}/plan", [
        'plan_id' => $this->premium->id, 'plan_expires_at' => now()->addYear()->toDateString(),
    ])->assertSessionHasNoErrors();

    $this->actingAs($this->admin)->get('/admin/dashboard')->assertOk();
});

it('keeps exactly one default plan', function () {
    $super = User::create([
        'name' => 'Owner', 'email' => 'owner@platform.test', 'password' => 'owner-pass1',
        'role' => Role::SuperAdmin->value, 'status' => 'active', 'email_verified_at' => now(),
    ]);

    $this->actingAs($super)->post('/superadmin/plans', [
        'name' => 'Basic', 'max_students' => 300, 'max_staff' => 25, 'duration_days' => 365, 'is_default' => 1,
    ]);

    expect(Plan::where('is_default', true)->pluck('name')->all())->toBe(['Basic']);
});
