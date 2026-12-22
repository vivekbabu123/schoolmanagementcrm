<?php

use App\Enums\Role;
use App\Models\Institute;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

function makeInstitute(): Institute
{
    return Institute::create([
        'name'   => 'Raj Public School',
        'type'   => 'school',
        'slug'   => 'raj-public-school',
        'email'  => 'office@rps.test',
        'status' => 'active',
    ]);
}

function makeUser(Institute $institute, array $attrs = []): User
{
    return User::create(array_merge([
        'institute_id'      => $institute->id,
        'name'              => 'Test User',
        'password'          => 'secret123',
        'role'              => Role::Student->value,
        'status'            => 'active',
        'email_verified_at' => now(),
    ], $attrs));
}

it('gives every new user a sequential Login ID from the institute initials', function () {
    $school = makeInstitute();

    $a = makeUser($school);
    $b = makeUser($school);

    expect($a->username)->toBe('RPS-1001')
        ->and($b->username)->toBe('RPS-1002')
        ->and($a->email)->toBeNull();
});

it('keeps a Login ID typed by the admin, upper-cased', function () {
    $user = makeUser(makeInstitute(), ['username' => 'rahul.7a']);

    expect($user->username)->toBe('RAHUL.7A');
});

it('logs in with email', function () {
    $user = makeUser(makeInstitute(), ['email' => 'rahul@example.com']);

    $this->post('/login', ['login' => 'rahul@example.com', 'password' => 'secret123'])
        ->assertRedirect($user->dashboardRoute());

    $this->assertAuthenticatedAs($user);
});

it('logs in with Login ID, case-insensitively', function () {
    $user = makeUser(makeInstitute());

    $this->post('/login', ['login' => strtolower($user->username), 'password' => 'secret123']);

    $this->assertAuthenticatedAs($user);
});

it('logs in with a mobile number in any common format', function () {
    $user = makeUser(makeInstitute(), ['phone' => '9876543210']);

    $this->post('/login', ['login' => '+91 98765-43210', 'password' => 'secret123']);

    $this->assertAuthenticatedAs($user);
});

it('picks the right account on a shared family mobile by password', function () {
    $school = makeInstitute();
    makeUser($school, ['phone' => '9876543210', 'password' => 'child-pass1']);
    $parent = makeUser($school, ['phone' => '9876543210', 'password' => 'parent-pass1', 'role' => Role::Guardian->value]);

    $this->post('/login', ['login' => '9876543210', 'password' => 'parent-pass1']);

    $this->assertAuthenticatedAs($parent);
});

it('asks for the Login ID when a shared mobile and password match two accounts', function () {
    $school = makeInstitute();
    makeUser($school, ['phone' => '9876543210']);
    makeUser($school, ['phone' => '9876543210', 'role' => Role::Guardian->value]);

    $this->post('/login', ['login' => '9876543210', 'password' => 'secret123'])
        ->assertSessionHasErrors('login');

    $this->assertGuest();
});

it('rejects a wrong password', function () {
    $user = makeUser(makeInstitute());

    $this->post('/login', ['login' => $user->username, 'password' => 'wrong-pass'])
        ->assertSessionHasErrors('login');

    $this->assertGuest();
});

it('does not log in a deactivated user', function () {
    $user = makeUser(makeInstitute(), ['status' => 'inactive']);

    $this->post('/login', ['login' => $user->username, 'password' => 'secret123'])
        ->assertSessionHasErrors('login');

    $this->assertGuest();
});

it('soft-deletes a user who has no email without crashing', function () {
    $user = makeUser(makeInstitute());

    $user->delete();

    expect(User::withTrashed()->find($user->id)->email)->toBeNull();
});

it('lets an admin add a user without an email and shows the new Login ID', function () {
    $school = makeInstitute();
    $admin  = makeUser($school, ['role' => Role::Admin->value, 'email' => 'admin@rps.test']);

    $this->actingAs($admin)
        ->post('/admin/users', [
            'name'     => 'Sunita Devi',
            'phone'    => '98765 11111',
            'password' => 'welcome123',
            'role'     => Role::Teacher->value,
        ])
        ->assertRedirect(route('admin.users.index'))
        ->assertSessionHas('success', fn ($msg) => str_contains($msg, 'Login ID: RPS-'));

    $teacher = User::where('name', 'Sunita Devi')->first();
    expect($teacher->email)->toBeNull()
        ->and($teacher->phone)->toBe('9876511111');
});

it('rejects a Login ID that is already taken', function () {
    $school = makeInstitute();
    $admin  = makeUser($school, ['role' => Role::Admin->value, 'email' => 'admin@rps.test']);
    makeUser($school, ['username' => 'RAHUL7']);

    $this->actingAs($admin)
        ->post('/admin/users', [
            'name'     => 'Another Rahul',
            'username' => 'rahul7',
            'password' => 'welcome123',
            'role'     => Role::Teacher->value,
        ])
        ->assertSessionHasErrors('username');
});
