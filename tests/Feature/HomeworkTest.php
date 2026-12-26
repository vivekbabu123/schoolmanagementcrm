<?php

use App\Enums\Role;
use App\Models\AcademicSession;
use App\Models\EduClass;
use App\Models\Homework;
use App\Models\Institute;
use App\Models\Plan;
use App\Models\Section;
use App\Models\User;
use App\Support\Modules;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;

uses(RefreshDatabase::class);

beforeEach(function () {
    Modules::flushCache();
    Storage::fake('private');

    $this->school = Institute::create([
        'name' => 'Raj Public School', 'type' => 'school', 'slug' => 'rps', 'email' => 'office@rps.test', 'status' => 'active',
    ]);
    AcademicSession::createDefaultFor($this->school->id);
    $this->class = EduClass::create(['institute_id' => $this->school->id, 'name' => 'Class 5', 'order' => 5]);
    $this->secA  = Section::create(['edu_class_id' => $this->class->id, 'name' => 'A']);
    $this->secB  = Section::create(['edu_class_id' => $this->class->id, 'name' => 'B']);

    $make = fn (array $a) => User::create($a + [
        'institute_id' => $this->school->id, 'password' => 'secret123', 'status' => 'active', 'email_verified_at' => now(),
    ]);
    $this->admin    = $make(['name' => 'Admin', 'email' => 'admin@rps.test', 'role' => Role::Admin->value]);
    $this->teacher  = $make(['name' => 'Amit Sharma', 'role' => Role::Teacher->value, 'subject' => 'Mathematics']);
    $this->teacher2 = $make(['name' => 'Neha Kapoor', 'role' => Role::Teacher->value, 'subject' => 'English']);
    $this->parent   = $make(['name' => 'Rajiv Verma', 'phone' => '9876500001', 'role' => Role::Guardian->value]);
    $this->other    = $make(['name' => 'Other Parent', 'phone' => '9876500002', 'role' => Role::Guardian->value]);
    $this->studentA = $make(['name' => 'Riya Verma', 'role' => Role::Student->value, 'edu_class_id' => $this->class->id, 'section_id' => $this->secA->id, 'guardian_id' => $this->parent->id]);
    $this->studentB = $make(['name' => 'Kabir Singh', 'role' => Role::Student->value, 'edu_class_id' => $this->class->id, 'section_id' => $this->secB->id, 'guardian_id' => $this->other->id]);
});

function giveHomework($test, array $overrides = []): Homework
{
    $test->actingAs($test->teacher)->post('/teacher/homework', $overrides + [
        'edu_class_id' => $test->class->id,
        'section_id'   => $test->secA->id,
        'subject'      => 'Mathematics',
        'title'        => 'Exercise 5.2, questions 1 to 10',
        'description'  => 'In the homework notebook.',
        'assigned_on'  => today()->toDateString(),
        'due_date'     => today()->addDay()->toDateString(),
        'attachment'   => UploadedFile::fake()->image('page.jpg', 600, 800),
    ])->assertRedirect('/teacher/homework')->assertSessionHasNoErrors();

    return Homework::withoutGlobalScopes()->latest('id')->first();
}

it('lets a teacher give homework with a photo to one section', function () {
    $hw = giveHomework($this);

    expect($hw->section_id)->toBe($this->secA->id)
        ->and($hw->created_by)->toBe($this->teacher->id)
        ->and($hw->academic_session_id)->not->toBeNull()
        ->and($hw->attachment_name)->toBe('page.jpg');
    Storage::disk('private')->assertExists($hw->attachment_path);

    $this->get('/teacher/homework')->assertOk()->assertSee('Exercise 5.2, questions 1 to 10')->assertSee('Class 5 - A');
});

it('shows homework only to the students and parents it was given to', function () {
    $hw = giveHomework($this);

    $this->actingAs($this->studentA)->get('/student/homework')->assertOk()->assertSee('Exercise 5.2')->assertSee('to submit by tomorrow');
    $this->actingAs($this->studentA)->get('/student/dashboard')->assertOk()->assertSee('Exercise 5.2');
    $this->actingAs($this->studentA)->get(route('homework.attachment', $hw))->assertOk();

    $this->actingAs($this->studentB)->get('/student/homework')->assertOk()->assertDontSee('Exercise 5.2');
    $this->actingAs($this->studentB)->get(route('homework.attachment', $hw))->assertNotFound();

    $this->actingAs($this->parent)->get('/guardian/homework')->assertOk()->assertSee('Exercise 5.2')->assertSee('Riya Verma');
    $this->actingAs($this->parent)->get('/guardian/dashboard')->assertOk()->assertSee('Exercise 5.2');
    $this->actingAs($this->parent)->get(route('homework.attachment', $hw))->assertOk();

    $this->actingAs($this->other)->get('/guardian/homework')->assertOk()->assertDontSee('Exercise 5.2');
    $this->actingAs($this->other)->get(route('homework.attachment', $hw))->assertNotFound();
});

it('gives whole-class homework to every section', function () {
    giveHomework($this, ['section_id' => null, 'title' => 'Learn tables 12 to 15', 'attachment' => null]);

    $this->actingAs($this->studentA)->get('/student/homework')->assertSee('Learn tables 12 to 15');
    $this->actingAs($this->studentB)->get('/student/homework')->assertSee('Learn tables 12 to 15');
});

it('lets only the teacher who gave it, or the admin, change it', function () {
    $hw = giveHomework($this);

    $this->actingAs($this->teacher2)->delete("/teacher/homework/{$hw->id}")->assertForbidden();
    $this->actingAs($this->teacher2)->put("/teacher/homework/{$hw->id}", ['title' => 'Hacked'])->assertForbidden();

    $this->actingAs($this->teacher)->put("/teacher/homework/{$hw->id}", [
        'edu_class_id' => $this->class->id, 'section_id' => $this->secA->id, 'subject' => 'Mathematics',
        'title' => 'Exercise 5.3 instead', 'assigned_on' => today()->toDateString(), 'remove_attachment' => 1,
    ])->assertRedirect('/teacher/homework');
    $old = $hw->attachment_path;
    expect($hw->fresh()->title)->toBe('Exercise 5.3 instead')->and($hw->fresh()->attachment_path)->toBeNull();
    Storage::disk('private')->assertMissing($old);

    $this->actingAs($this->admin)->delete("/admin/homework/{$hw->id}")->assertRedirect();
    expect(Homework::withoutGlobalScopes()->find($hw->id))->toBeNull();
});

it('rejects a section of another class and a submit date before the homework date', function () {
    $other = EduClass::create(['institute_id' => $this->school->id, 'name' => 'Class 6', 'order' => 6]);
    $sec6  = Section::create(['edu_class_id' => $other->id, 'name' => 'A']);

    $this->actingAs($this->teacher)->post('/teacher/homework', [
        'edu_class_id' => $this->class->id, 'section_id' => $sec6->id, 'subject' => 'Maths', 'title' => 'x',
        'assigned_on' => today()->toDateString(), 'due_date' => today()->subDay()->toDateString(),
    ])->assertSessionHasErrors(['section_id', 'due_date']);

    expect(Homework::withoutGlobalScopes()->count())->toBe(0);
});

it('shows the admin which classes got no homework today', function () {
    EduClass::create(['institute_id' => $this->school->id, 'name' => 'Class 6', 'order' => 6]);
    giveHomework($this, ['attachment' => null]);

    $this->actingAs($this->admin)->get('/admin/homework')->assertOk()
        ->assertSee('Exercise 5.2')->assertSee('Amit Sharma')
        ->assertSee('1 of 2 classes have no homework yet today');
});

it('hides homework when the plan leaves the module out', function () {
    Plan::where('name', 'Free')->update(['modules' => ['attendance']]);

    $this->actingAs($this->teacher)->get('/teacher/homework')->assertRedirect('/teacher/dashboard');
    $this->actingAs($this->studentA)->get('/student/dashboard')->assertOk()->assertDontSee("Today's Homework");
});
