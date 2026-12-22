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
    $this->admin = User::create([
        'institute_id' => $school->id, 'name' => 'Admin', 'email' => 'admin@rps.test',
        'password' => 'admin-pass1', 'role' => Role::Admin->value, 'status' => 'active',
        'email_verified_at' => now(),
    ]);
});

it('ties each login to a fresh token', function () {
    $this->post('/login', ['login' => 'admin@rps.test', 'password' => 'admin-pass1']);
    $first = $this->admin->fresh()->session_token;

    expect($first)->not->toBeNull()
        ->and(session(SingleSession::SESSION_KEY))->toBe($first);

    $this->post('/logout');
    $this->post('/login', ['login' => 'admin@rps.test', 'password' => 'admin-pass1']);

    expect($this->admin->fresh()->session_token)->not->toBe($first);
});

it('signs out the older device once the account logs in elsewhere', function () {
    $this->admin->forceFill(['session_token' => 'token-of-new-device'])->save();

    $this->actingAs($this->admin)
        ->withSession([SingleSession::SESSION_KEY => 'token-of-old-device'])
        ->get('/admin/dashboard')
        ->assertRedirect(route('login'))
        ->assertSessionHasErrors('login');

    $this->assertGuest();
});

it('keeps the newest device signed in', function () {
    $this->admin->forceFill(['session_token' => 'token-of-new-device'])->save();

    $this->actingAs($this->admin)
        ->withSession([SingleSession::SESSION_KEY => 'token-of-new-device'])
        ->get('/admin/dashboard')
        ->assertOk();
});

it('invalidates other devices remember-me cookies on login', function () {
    $this->admin->forceFill(['remember_token' => 'old-device-cookie'])->save();

    $this->post('/login', ['login' => 'admin@rps.test', 'password' => 'admin-pass1']);

    expect($this->admin->fresh()->remember_token)->not->toBe('old-device-cookie');
});

it('does not kick the current device out on a refused login attempt', function () {
    $this->admin->forceFill(['session_token' => 'current-device'])->save();

    $this->post('/login', ['login' => 'admin@rps.test', 'password' => 'wrong-pass']);

    expect($this->admin->fresh()->session_token)->toBe('current-device');
});

it('allows many devices when switched off', function () {
    config(['auth.single_session' => false]);
    $this->admin->forceFill(['session_token' => 'token-of-new-device'])->save();

    $this->actingAs($this->admin)
        ->withSession([SingleSession::SESSION_KEY => 'token-of-old-device'])
        ->get('/admin/dashboard')
        ->assertOk();
});
