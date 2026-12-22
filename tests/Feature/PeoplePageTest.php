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
    $make = fn (Role $role, string $name) => User::create([
        'institute_id' => $this->school->id, 'name' => $name, 'password' => 'secret123',
        'role' => $role->value, 'status' => 'active', 'email_verified_at' => now(),
    ]);
    $this->admin = $make(Role::Admin, 'Admin');
    $make(Role::Teacher, 'Priya Teacher');
    $make(Role::Student, 'Rahul Student');
});

it('lists only the chosen role, with a role-specific add button', function () {
    $this->actingAs($this->admin)->get('/admin/users?role=teacher')
        ->assertOk()
        ->assertSee('Priya Teacher')
        ->assertDontSee('Rahul Student')
        ->assertSee('Add teacher')
        ->assertSee('name="role" value="teacher"', false);
});

it('lists everyone and offers the role picker on the All tab', function () {
    $this->actingAs($this->admin)->get('/admin/users')
        ->assertOk()
        ->assertSee('Priya Teacher')
        ->assertSee('Rahul Student')
        ->assertSee('id="pick_student"', false);
});

it('returns to the list the drawer was opened from', function () {
    $this->actingAs($this->admin)->post('/admin/users', [
        'role' => 'teacher', 'name' => 'New Teacher', 'password' => 'start-pass1', 'list_role' => 'teacher',
    ])->assertRedirect(route('admin.users.index', ['role' => 'teacher']));

    expect(User::where('name', 'New Teacher')->where('role', 'teacher')->exists())->toBeTrue();
});

it('reopens the drawer after a failed save', function () {
    $this->actingAs($this->admin)
        ->from('/admin/users?role=teacher')
        ->post('/admin/users', ['role' => 'teacher', 'name' => '', 'password' => 'x', '_panel' => 1])
        ->assertRedirect('/admin/users?role=teacher');

    $this->actingAs($this->admin)->get('/admin/users?role=teacher')
        ->assertSee('getOrCreateInstance(panel).show()', false);
});

it('admits a student and creates the parent from the same form', function () {
    $class = \App\Models\EduClass::create(['institute_id' => $this->school->id, 'name' => '5', 'order' => 5]);

    $this->actingAs($this->admin)->post('/admin/users', [
        'role' => 'student', 'name' => 'aarav sharma', 'password' => 'start-pass1', 'edu_class_id' => $class->id,
        'roll_no' => '12', 'father_name' => 'ramesh sharma', 'parent_phone' => '98765 43210', 'list_role' => 'student',
    ])->assertSessionHasNoErrors()->assertSessionHas('success', fn ($m) => str_contains($m, 'Parent account created for Ramesh Sharma'));

    $student = User::where('role', 'student')->where('name', 'Aarav Sharma')->sole();
    $parent  = $student->guardian;

    expect($student->edu_class_id)->toBe($class->id)
        ->and($student->admission_no)->toBe('1001')
        ->and($student->father_name)->toBe('Ramesh Sharma')
        ->and($parent->role->value)->toBe('parent')
        ->and($parent->name)->toBe('Ramesh Sharma')
        ->and($parent->phone)->toBe('9876543210');

    // A sibling with the same parent mobile joins the same parent.
    $this->actingAs($this->admin)->post('/admin/users', [
        'role' => 'student', 'name' => 'Anaya Sharma', 'password' => 'start-pass1', 'edu_class_id' => $class->id,
        'parent_phone' => '+91 98765-43210',
    ])->assertSessionHasNoErrors();

    $sibling = User::where('name', 'Anaya Sharma')->sole();
    expect($sibling->guardian_id)->toBe($parent->id)
        ->and($sibling->admission_no)->toBe('1002')
        ->and(User::where('role', 'parent')->count())->toBe(1);

    $this->actingAs($this->admin)->get('/admin/users?role=parent')->assertSee('Parent of')->assertSee('Anaya Sharma');
    $this->actingAs($this->admin)->get('/admin/users?role=student')->assertSee('Class 5')->assertSee('Roll 12');
});

it('requires a class for a student once the school has classes', function () {
    \App\Models\EduClass::create(['institute_id' => $this->school->id, 'name' => '5', 'order' => 5]);

    $this->actingAs($this->admin)->post('/admin/users', [
        'role' => 'student', 'name' => 'No Class', 'password' => 'start-pass1',
    ])->assertSessionHasErrors('edu_class_id');
});

it('requires a designation for an employee and shows it', function () {
    $this->actingAs($this->admin)->post('/admin/users', [
        'role' => 'employee', 'name' => 'Gudiya', 'password' => 'start-pass1',
    ])->assertSessionHasErrors('designation');

    $this->actingAs($this->admin)->post('/admin/users', [
        'role' => 'employee', 'name' => 'Gudiya', 'password' => 'start-pass1', 'designation' => 'Accountant',
    ])->assertSessionHasNoErrors();

    $this->actingAs($this->admin)->get('/admin/users?role=employee')->assertSee('Accountant');
});
