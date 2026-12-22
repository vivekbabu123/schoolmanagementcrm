<?php

use App\Enums\Role;
use App\Models\Institute;
use App\Models\User;
use App\Support\SingleSession;
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

beforeEach(function () {
    $school = Institute::create([
        'name' => 'Raj Public School', 'type' => 'school', 'slug' => 'rps',
        'email' => 'office@rps.test', 'status' => 'active',
    ]);
    $this->user = User::create([
        'institute_id' => $school->id, 'name' => 'Teacher', 'email' => 'teacher@rps.test',
        'password' => 'teacher-pass1', 'role' => Role::Teacher->value, 'status' => 'active',
        'email_verified_at' => now(),
    ]);
    $this->admin = User::create([
        'institute_id' => $school->id, 'name' => 'Admin', 'email' => 'admin@rps.test',
        'password' => 'admin-pass1', 'role' => Role::Admin->value, 'status' => 'active',
        'email_verified_at' => now(),
    ]);
});

it('ties each login to a fresh token', function () {
    $this->post('/login', ['login' => 'teacher@rps.test', 'password' => 'teacher-pass1']);
    $first = $this->user->fresh()->session_token;

    expect($first)->not->toBeNull()
        ->and(session(SingleSession::SESSION_KEY))->toBe($first);

    $this->post('/logout');
    $this->post('/login', ['login' => 'teacher@rps.test', 'password' => 'teacher-pass1']);

    expect($this->user->fresh()->session_token)->not->toBe($first);
});

it('signs out the older device once the account logs in elsewhere', function () {
    $this->user->forceFill(['session_token' => 'token-of-new-device'])->save();

    $this->actingAs($this->user)
        ->withSession([SingleSession::SESSION_KEY => 'token-of-old-device'])
        ->get('/teacher/dashboard')
        ->assertRedirect(route('login'))
        ->assertSessionHasErrors('login');

    $this->assertGuest();
});

it('keeps the newest device signed in', function () {
    $this->user->forceFill(['session_token' => 'token-of-new-device'])->save();

    $this->actingAs($this->user)
        ->withSession([SingleSession::SESSION_KEY => 'token-of-new-device'])
        ->get('/teacher/dashboard')
        ->assertOk();
});

it('invalidates other devices remember-me cookies on login', function () {
    $this->user->forceFill(['remember_token' => 'old-device-cookie'])->save();

    $this->post('/login', ['login' => 'teacher@rps.test', 'password' => 'teacher-pass1']);

    expect($this->user->fresh()->remember_token)->not->toBe('old-device-cookie');
});

it('does not kick the current device out on a refused login attempt', function () {
    $this->user->forceFill(['session_token' => 'current-device'])->save();

    $this->post('/login', ['login' => 'teacher@rps.test', 'password' => 'wrong-pass']);

    expect($this->user->fresh()->session_token)->toBe('current-device');
});

it('allows many devices when switched off', function () {
    config(['auth.single_session' => false]);
    $this->user->forceFill(['session_token' => 'token-of-new-device'])->save();

    $this->actingAs($this->user)
        ->withSession([SingleSession::SESSION_KEY => 'token-of-old-device'])
        ->get('/teacher/dashboard')
        ->assertOk();
});

it('lets admins stay logged in on several devices', function () {
    $this->post('/login', ['login' => 'admin@rps.test', 'password' => 'admin-pass1']);

    expect($this->admin->fresh()->session_token)->toBeNull();

    $this->admin->forceFill(['session_token' => 'token-of-other-device'])->save();

    $this->actingAs($this->admin)
        ->withSession([SingleSession::SESSION_KEY => 'token-of-old-device'])
        ->get('/admin/dashboard')
        ->assertOk();
});

it('lets the superadmin stay logged in on several devices', function () {
    $superadmin = User::create([
        'name' => 'Owner', 'email' => 'owner@platform.test', 'password' => 'owner-pass1',
        'role' => Role::SuperAdmin->value, 'status' => 'active', 'email_verified_at' => now(),
        'session_token' => 'token-of-other-device',
    ]);

    $this->actingAs($superadmin)
        ->withSession([SingleSession::SESSION_KEY => 'token-of-old-device'])
        ->get('/superadmin/dashboard')
        ->assertOk();
});
