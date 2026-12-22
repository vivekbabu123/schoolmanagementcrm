<?php

use App\Enums\Role;
use App\Models\Institute;
use App\Models\User;
use App\Models\UserDevice;
use App\Support\DeviceSessions;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\Request;

uses(RefreshDatabase::class);

function deviceFor(User $user, string $agent = 'Mozilla/5.0 (Windows NT 10.0) Chrome/120.0 Safari/537.36'): string
{
    return DeviceSessions::start($user, Request::create('/', 'GET', server: ['HTTP_USER_AGENT' => $agent]));
}

beforeEach(function () {
    $this->school = Institute::create([
        'name' => 'Raj Public School', 'type' => 'school', 'slug' => 'rps',
        'email' => 'office@rps.test', 'status' => 'active',
    ]);
    $this->user = User::create([
        'institute_id' => $this->school->id, 'name' => 'Teacher', 'email' => 'teacher@rps.test',
        'password' => 'teacher-pass1', 'role' => Role::Teacher->value, 'status' => 'active',
        'email_verified_at' => now(),
    ]);
    $this->admin = User::create([
        'institute_id' => $this->school->id, 'name' => 'Admin', 'email' => 'admin@rps.test',
        'password' => 'admin-pass1', 'role' => Role::Admin->value, 'status' => 'active',
        'email_verified_at' => now(),
    ]);
    $this->super = User::create([
        'name' => 'Owner', 'email' => 'owner@platform.test', 'password' => 'owner-pass1',
        'role' => Role::SuperAdmin->value, 'status' => 'active', 'email_verified_at' => now(),
    ]);
});

it('registers the device on login', function () {
    $this->post('/login', ['login' => 'teacher@rps.test', 'password' => 'teacher-pass1'], ['User-Agent' => 'Mozilla/5.0 (iPhone; CPU iPhone OS 17_0) Mobile Safari/604.1']);

    $device = UserDevice::where('user_id', $this->user->id)->sole();

    expect(session(DeviceSessions::SESSION_KEY))->not->toBeNull()
        ->and($device->token)->toBe(hash('sha256', session(DeviceSessions::SESSION_KEY)))
        ->and($device->label())->toBe('Safari on iPhone');
});

it('signs out the older device when the limit of one is reached', function () {
    $old = deviceFor($this->user);
    $this->user->forceFill(['remember_token' => 'old-device-cookie'])->save();

    $this->post('/login', ['login' => 'teacher@rps.test', 'password' => 'teacher-pass1']);

    expect(UserDevice::where('user_id', $this->user->id)->count())->toBe(1)
        ->and(DeviceSessions::current($this->user, $old))->toBeNull()
        ->and($this->user->fresh()->remember_token)->not->toBe('old-device-cookie');

    $this->post('/logout');

    $this->actingAs($this->user)
        ->withSession([DeviceSessions::SESSION_KEY => $old, DeviceSessions::SESSION_KEY.'_user' => $this->user->id])
        ->get('/teacher/dashboard')
        ->assertRedirect(route('login'))
        ->assertSessionHasErrors('login');

    $this->assertGuest();
});

it('keeps as many devices as the institute allows', function () {
    $this->school->update(['max_devices' => 2]);
    $first = deviceFor($this->user);

    $this->post('/login', ['login' => 'teacher@rps.test', 'password' => 'teacher-pass1']);
    expect(DeviceSessions::current($this->user, $first))->not->toBeNull();

    $this->post('/logout');
    $this->post('/login', ['login' => 'teacher@rps.test', 'password' => 'teacher-pass1']);

    // first + the latest; the logged-out one is gone
    expect(UserDevice::where('user_id', $this->user->id)->count())->toBe(2);
});

it('evicts the least recently used device first', function () {
    $this->school->update(['max_devices' => 2]);
    $stale = deviceFor($this->user);
    $fresh = deviceFor($this->user);
    UserDevice::where('token', hash('sha256', $stale))->update(['last_seen_at' => now()->subMinutes(30)]);

    deviceFor($this->user);

    expect(DeviceSessions::current($this->user, $stale))->toBeNull()
        ->and(DeviceSessions::current($this->user, $fresh))->not->toBeNull();
});

it('keeps the current device signed in', function () {
    $token = deviceFor($this->user);

    $this->actingAs($this->user)
        ->withSession([DeviceSessions::SESSION_KEY => $token, DeviceSessions::SESSION_KEY.'_user' => $this->user->id])
        ->get('/teacher/dashboard')
        ->assertOk();
});

it('does not touch other devices on a refused login attempt', function () {
    $token = deviceFor($this->user);

    $this->post('/login', ['login' => 'teacher@rps.test', 'password' => 'wrong-pass']);

    expect(DeviceSessions::current($this->user, $token))->not->toBeNull();
});

it('forgets the device on logout', function () {
    $this->post('/login', ['login' => 'teacher@rps.test', 'password' => 'teacher-pass1']);
    $this->post('/logout');

    expect(UserDevice::where('user_id', $this->user->id)->count())->toBe(0);
});

it('lets admins use any number of devices', function () {
    $a = deviceFor($this->admin);
    $b = deviceFor($this->admin);

    $this->post('/login', ['login' => 'admin@rps.test', 'password' => 'admin-pass1']);

    expect(DeviceSessions::current($this->admin, $a))->not->toBeNull()
        ->and(DeviceSessions::current($this->admin, $b))->not->toBeNull();
});

it('has no device limit when switched off', function () {
    config(['auth.single_session' => false]);
    $a = deviceFor($this->user);
    deviceFor($this->user);

    expect(DeviceSessions::current($this->user, $a))->not->toBeNull();
});

it('never tracks the superadmin', function () {
    $this->post('/login', ['login' => 'owner@platform.test', 'password' => 'owner-pass1']);

    expect(UserDevice::where('user_id', $this->super->id)->count())->toBe(0);
    $this->get('/superadmin/dashboard')->assertOk();
});

it('lists live sessions and logs out a single device', function () {
    deviceFor($this->user, 'Mozilla/5.0 (Macintosh; Intel Mac OS X 14_0) Version/17.0 Safari/605.1.15');
    $device = UserDevice::sole();

    $this->actingAs($this->super)->get('/superadmin/sessions')
        ->assertOk()->assertSee('Teacher')->assertSee('Safari on macOS');

    $this->actingAs($this->super)->get('/superadmin/institutes')
        ->assertOk()->assertSee('Raj Public School');

    $this->actingAs($this->super)->delete("/superadmin/sessions/{$device->id}")->assertRedirect();

    expect(UserDevice::count())->toBe(0);
});

it('logs out everyone of an institute, and on suspend', function () {
    deviceFor($this->user);
    deviceFor($this->admin);

    $this->actingAs($this->super)->post("/superadmin/institutes/{$this->school->id}/logout-all")->assertRedirect();
    expect(UserDevice::count())->toBe(0);

    deviceFor($this->user);
    $this->actingAs($this->super)->post("/superadmin/institutes/{$this->school->id}/toggle-status");
    expect(UserDevice::count())->toBe(0)
        ->and($this->school->fresh()->isActive())->toBeFalse();
});

it('saves plan and limits, and the institute cap overrides the plan', function () {
    $this->actingAs($this->super)->patch("/superadmin/institutes/{$this->school->id}/plan", [
        'plan_id' => $this->school->plan_id, 'plan_expires_at' => '2030-01-01',
        'max_devices' => 3, 'student_limit' => 2, 'staff_limit' => '',
    ])->assertSessionHasNoErrors();

    $school = $this->school->fresh();

    expect($school->max_devices)->toBe(3)
        ->and($school->studentLimit())->toBe(2)
        ->and($school->staff_limit)->toBeNull()
        ->and($school->staffLimit())->toBe($school->plan->max_staff)
        ->and($school->remainingSlots(Role::Student))->toBe(2);
});
