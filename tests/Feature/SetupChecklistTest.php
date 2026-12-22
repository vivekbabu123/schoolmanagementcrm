<?php

use App\Enums\Role;
use App\Models\AcademicSession;
use App\Models\EduClass;
use App\Models\Institute;
use App\Models\User;
use App\Support\SetupChecklist;
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

beforeEach(function () {
    $this->school = Institute::create([
        'name' => 'Raj Public School', 'type' => 'school', 'slug' => 'rps',
        'email' => 'office@rps.test', 'status' => 'active',
    ]);
    $this->admin = User::create([
        'institute_id' => $this->school->id, 'name' => 'Admin', 'password' => 'secret123',
        'role' => Role::Admin->value, 'status' => 'active', 'email_verified_at' => now(),
    ]);
});

function stepDone(Institute $school): array
{
    return collect(SetupChecklist::for($school))->pluck('done', 'key')->all();
}

it('shows the getting started steps on a new school dashboard', function () {
    $this->actingAs($this->admin)->get('/admin/dashboard')
        ->assertOk()
        ->assertSee('Getting started with Raj Public School')
        ->assertSee('Create classes &amp; sections', false);

    expect(stepDone($this->school))->toMatchArray(['classes' => false, 'teachers' => false, 'students' => false]);
});

it('ticks steps as the school sets itself up', function () {
    $this->actingAs($this->admin);
    $class   = EduClass::create(['institute_id' => $this->school->id, 'name' => '5', 'order' => 5]);
    $teacher = User::create([
        'institute_id' => $this->school->id, 'name' => 'Teacher', 'password' => 'secret123',
        'role' => Role::Teacher->value, 'status' => 'active', 'email_verified_at' => now(),
    ]);

    expect(stepDone($this->school))->toMatchArray(['classes' => true, 'teachers' => true, 'class_teachers' => false]);

    $class->update(['class_teacher_id' => $teacher->id]);

    expect(stepDone($this->school)['class_teachers'])->toBeTrue();
});

it('hides fee and timetable steps when the plan leaves those modules out', function () {
    $this->school->plan->update(['modules' => ['attendance']]);

    expect(collect(SetupChecklist::for($this->school->fresh()))->pluck('key'))
        ->not->toContain('fees')
        ->not->toContain('timetable');
});
