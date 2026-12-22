<?php

use App\Enums\Role;
use App\Models\Institute;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

beforeEach(function () {
    $this->school = Institute::create([
        'name' => 'Raj Public School', 'type' => 'school', 'slug' => 'rps',
        'email' => 'office@rps.test', 'status' => 'active',
    ]);
    $this->admin = User::create([
        'institute_id' => $this->school->id, 'name' => 'Admin', 'email' => 'admin@rps.test',
        'password' => 'admin-pass1', 'role' => Role::Admin->value, 'status' => 'active',
        'email_verified_at' => now(),
    ]);
});

function flaggedTeacher(Institute $school): User
{
    return User::create([
        'institute_id' => $school->id, 'name' => 'Sunita', 'password' => 'given-pass1',
        'role' => Role::Teacher->value, 'status' => 'active', 'email_verified_at' => now(),
        'must_change_password' => true,
    ]);
}

it('flags a user the admin creates', function () {
    $this->actingAs($this->admin)->post('/admin/users', [
        'name' => 'Sunita', 'password' => 'given-pass1', 'role' => Role::Teacher->value,
    ]);

    expect(User::where('name', 'Sunita')->first()->must_change_password)->toBeTrue();
});

it('flags a user after an admin password reset', function () {
    $teacher = flaggedTeacher($this->school);
    $teacher->forceFill(['must_change_password' => false])->save();

    $this->actingAs($this->admin)->put("/admin/users/{$teacher->id}/password", [
        'password' => 'reset-pass1', 'password_confirmation' => 'reset-pass1',
    ]);

    expect($teacher->fresh()->must_change_password)->toBeTrue();
});

it('sends a flagged user to the set-password page from every page', function () {
    $teacher = flaggedTeacher($this->school);

    $this->actingAs($teacher)->get('/teacher/dashboard')->assertRedirect(route('password.force'));
    $this->actingAs($teacher)->get('/profile')->assertRedirect(route('password.force'));
    $this->actingAs($teacher)->get('/set-password')->assertOk()->assertSee($teacher->username);
});

it('still lets a flagged user log out', function () {
    $this->actingAs(flaggedTeacher($this->school))->post('/logout')->assertRedirect(route('login'));

    $this->assertGuest();
});

it('clears the flag once they choose their own password', function () {
    $teacher = flaggedTeacher($this->school);

    $this->actingAs($teacher)->post('/set-password', [
        'password' => 'my-own-pass1', 'password_confirmation' => 'my-own-pass1',
    ])->assertRedirect($teacher->dashboardRoute());

    $teacher->refresh();
    expect($teacher->must_change_password)->toBeFalse()
        ->and(Hash::check('my-own-pass1', $teacher->password))->toBeTrue();

    $this->actingAs($teacher)->get('/teacher/dashboard')->assertOk();
});

it('refuses to keep the password they were given', function () {
    $teacher = flaggedTeacher($this->school);

    $this->actingAs($teacher)->post('/set-password', [
        'password' => 'given-pass1', 'password_confirmation' => 'given-pass1',
    ])->assertSessionHasErrors('password');

    expect($teacher->fresh()->must_change_password)->toBeTrue();
});

it('leaves users without the flag alone', function () {
    $this->actingAs($this->admin)->get('/admin/dashboard')->assertOk();
    $this->actingAs($this->admin)->get('/set-password')->assertRedirect($this->admin->dashboardRoute());
});
