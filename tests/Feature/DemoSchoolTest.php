<?php

use App\Actions\CreateDemoInstituteAction;
use App\Enums\Role;
use App\Models\Attendance;
use App\Models\FeePayment;
use App\Models\Institute;
use App\Models\User;
use App\Support\SetupChecklist;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Storage;

uses(RefreshDatabase::class);

beforeEach(function () {
    Storage::fake('private');
    $this->real = Institute::create([
        'name' => 'Real School', 'type' => 'school', 'slug' => 'real', 'email' => 'office@real.test', 'status' => 'active',
    ]);
    $this->realAdmin = User::create([
        'institute_id' => $this->real->id, 'name' => 'Real Admin', 'password' => 'secret123',
        'role' => Role::Admin->value, 'status' => 'active', 'email_verified_at' => now(),
    ]);
});

// One test, two builds: building the demo takes ~25 seconds each time.
it('builds a ready-to-show demo school, only for the superadmin, and resets only itself', function () {
    // A school admin cannot create it.
    $this->actingAs($this->realAdmin)->post('/superadmin/demo-school')->assertRedirect();
    expect(CreateDemoInstituteAction::find())->toBeNull();

    $sa = User::create([
        'name' => 'SA', 'email' => 'sa@test.test', 'password' => 'secret123',
        'role' => Role::SuperAdmin->value, 'status' => 'active', 'email_verified_at' => now(),
    ]);
    $this->actingAs($sa)->post('/superadmin/demo-school')
        ->assertRedirect(route('superadmin.institutes.index'))
        ->assertSessionHas('success');

    $demo  = CreateDemoInstituteAction::find();
    $count = fn (string $role) => User::where('institute_id', $demo->id)->where('role', $role)->count();
    $sessionId = \App\Models\AcademicSession::currentFor($demo->id)->id;

    expect($count(Role::Student->value))->toBeGreaterThan(150)
        ->and($count(Role::Teacher->value))->toBeGreaterThan(10)
        ->and($count(Role::Guardian->value))->toBeGreaterThan(100)
        ->and(FeePayment::where('institute_id', $demo->id)->count())->toBeGreaterThan(500)
        ->and(Attendance::withoutGlobalScopes()->where('academic_session_id', $sessionId)->count())->toBeGreaterThan(1000)
        ->and($demo->logo)->not->toBeNull()
        // Every setup step is already done, so the demo dashboard looks "live".
        ->and(collect(SetupChecklist::for($demo))->every(fn ($step) => $step['done']))->toBeTrue();

    // Reset: the old demo goes, a fresh one comes, the real school stays.
    $this->app['auth']->forgetGuards();
    $result = app(CreateDemoInstituteAction::class)->execute();

    expect(Institute::find($demo->id))->toBeNull()
        ->and(Institute::where('slug', CreateDemoInstituteAction::SLUG)->count())->toBe(1)
        ->and(Institute::find($this->real->id))->not->toBeNull()
        ->and(User::find($this->realAdmin->id))->not->toBeNull()
        ->and(array_keys($result['logins']))->toBe(['Admin', 'Teacher', 'Student', 'Parent', 'Employee']);

    // The printed logins really work with the demo password.
    $this->post('/logout');
    $this->post('/login', ['login' => $result['logins']['Admin']['login'], 'password' => CreateDemoInstituteAction::PASSWORD])
        ->assertRedirect('/admin/dashboard');
    $this->get('/admin/dashboard')->assertOk()->assertSee('Sunrise Public School');
    $this->get('/admin/fees')->assertOk();
    $this->get('/admin/reports')->assertOk();
});
