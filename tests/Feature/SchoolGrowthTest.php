<?php

use App\Enums\Role;
use App\Models\AcademicSession;
use App\Models\EduClass;
use App\Models\Enquiry;
use App\Models\Expense;
use App\Models\FeeCollection;
use App\Models\FeePaymentRequest;
use App\Models\FeeStructure;
use App\Models\Institute;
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
        'upi_id' => 'rps.school@okhdfc', 'receipt_prefix' => 'RPS',
    ]);
    $this->session = AcademicSession::createDefaultFor($this->school->id);
    $this->class = EduClass::create(['institute_id' => $this->school->id, 'name' => 'Class 5', 'order' => 5]);
    $this->sec   = Section::create(['edu_class_id' => $this->class->id, 'name' => 'A']);

    $make = fn (array $a) => User::create($a + [
        'institute_id' => $this->school->id, 'password' => 'secret123', 'status' => 'active', 'email_verified_at' => now(),
    ]);
    $this->admin   = $make(['name' => 'Admin', 'email' => 'admin@rps.test', 'role' => Role::Admin->value]);
    $this->parent  = $make(['name' => 'Rajiv Verma', 'phone' => '9876500001', 'role' => Role::Guardian->value]);
    $this->other   = $make(['name' => 'Other Parent', 'phone' => '9876500002', 'role' => Role::Guardian->value]);
    $this->student = $make(['name' => 'Riya Verma', 'role' => Role::Student->value, 'edu_class_id' => $this->class->id,
        'section_id' => $this->sec->id, 'guardian_id' => $this->parent->id, 'admission_no' => 'A-101', 'father_name' => 'Rajiv Verma']);

    $fee = FeeStructure::create(['institute_id' => $this->school->id, 'academic_session_id' => $this->session->id, 'edu_class_id' => $this->class->id, 'name' => 'Tuition Fee', 'amount' => 1500, 'frequency' => 'monthly']);
    $this->bill = FeeCollection::create(['academic_session_id' => $this->session->id, 'fee_structure_id' => $fee->id, 'student_id' => $this->student->id, 'amount' => 1500,
        'paid_amount' => 0, 'due_date' => today()->subDays(3)->toDateString(), 'status' => 'pending']);
});

it('puts WhatsApp reminders on the defaulters list', function () {
    $this->actingAs($this->admin)->get('/admin/reports/fee-defaulters')->assertOk()
        ->assertSee('https://wa.me/919876500001', false)->assertSee('Remind next parent');
});

it('lets a parent pay by UPI and the admin approve it into a receipt', function () {
    $this->actingAs($this->parent)->get("/guardian/child/{$this->student->id}/fees")->assertOk()
        ->assertSee('Pay ₹1,500 by UPI')->assertSee('upi://pay?pa=rps.school%40okhdfc', false);

    $this->post('/guardian/fees/upi', [
        'fee_collection_id' => $this->bill->id, 'amount' => 1500, 'utr' => '412345678901',
        'screenshot' => UploadedFile::fake()->image('paid.jpg'),
    ])->assertSessionHasNoErrors()->assertRedirect();

    $req = FeePaymentRequest::withoutGlobalScopes()->sole();
    expect($req->status)->toBe('pending')->and($req->submitted_by)->toBe($this->parent->id);
    $this->get("/guardian/child/{$this->student->id}/fees")->assertSee('school is verifying');

    // the same UTR can't be used twice, and another parent can't pay this bill
    $this->post('/guardian/fees/upi', ['fee_collection_id' => $this->bill->id, 'amount' => 100, 'utr' => '412345678901'])->assertSessionHasErrors('utr');
    $this->actingAs($this->other)->post('/guardian/fees/upi', ['fee_collection_id' => $this->bill->id, 'amount' => 100, 'utr' => '499999999999'])->assertForbidden();

    $this->actingAs($this->admin)->get('/admin/fees/upi')->assertOk()->assertSee('412345678901')->assertSee('Riya Verma');
    $this->post("/admin/fees/upi/{$req->id}/approve")->assertRedirect()->assertSessionHas('whatsapp_receipt');

    expect($req->fresh()->status)->toBe('approved')->and($req->fresh()->fee_payment_id)->not->toBeNull()
        ->and($this->bill->fresh()->status)->toBe('paid');
    $this->actingAs($this->parent)->get("/guardian/child/{$this->student->id}/fees")->assertDontSee('Pay ₹1,500 by UPI');
});

it('lets the admin reject a UPI payment that never arrived', function () {
    $this->actingAs($this->student)->post('/student/fees/upi', ['fee_collection_id' => $this->bill->id, 'amount' => 1500, 'utr' => '412345678902'])
        ->assertSessionHasNoErrors();
    $req = FeePaymentRequest::withoutGlobalScopes()->sole();

    $this->actingAs($this->admin)->post("/admin/fees/upi/{$req->id}/reject", ['review_note' => 'Not in bank statement'])->assertRedirect();
    expect($req->fresh()->status)->toBe('rejected')->and($this->bill->fresh()->status)->toBe('pending');
    $this->actingAs($this->student)->get('/student/fees')->assertSee('Not in bank statement')->assertSee('by UPI');
});

it('prints ID cards with photos and certificates', function () {
    $this->actingAs($this->admin)->post("/admin/id-cards/photo/{$this->student->id}", ['photo' => UploadedFile::fake()->image('riya.jpg', 300, 400)])
        ->assertSessionHasNoErrors();
    $photo = $this->student->fresh()->photo;
    Storage::disk('private')->assertExists($photo);
    $this->get("/users/{$this->student->id}/photo")->assertOk();

    $this->get("/admin/id-cards?class={$this->class->id}")->assertOk()->assertSee('Riya Verma')->assertSee('Print ID cards');
    $this->get("/admin/id-cards/print?class={$this->class->id}&section={$this->sec->id}")->assertOk()->assertSee('Riya Verma')->assertSee('A-101');
    $this->get('/admin/id-cards/print?staff=1')->assertNotFound(); // no staff yet

    foreach (['bonafide' => 'Bonafide Certificate', 'character' => 'Character Certificate', 'transfer' => 'Transfer Certificate'] as $type => $title) {
        $this->get("/admin/certificates/{$this->student->id}?type={$type}")->assertOk()->assertSee($title)->assertSee('Rajiv Verma');
    }
    $this->get("/admin/certificates/{$this->student->id}?type=transfer")->assertSee('No — ₹1,500 pending');
    $this->get("/admin/certificates/{$this->admin->id}")->assertNotFound();

    // another school's admin can't see the photo
    $other = Institute::create(['name' => 'Other', 'type' => 'school', 'slug' => 'oth', 'email' => 'o@o.test', 'status' => 'active']);
    $otherAdmin = User::create(['institute_id' => $other->id, 'name' => 'X', 'email' => 'x@o.test', 'password' => 'secret123', 'role' => 'admin', 'status' => 'active', 'email_verified_at' => now()]);
    $this->actingAs($otherAdmin)->get("/users/{$this->student->id}/photo")->assertNotFound();
});

it('tracks admission enquiries from the public form to admission', function () {
    $this->get('/admission-enquiry/rps')->assertOk()->assertSee('Admission enquiry')->assertSee('Class 5');
    $this->post('/admission-enquiry/rps', ['student_name' => 'Aarav Mehta', 'parent_name' => 'Rohit Mehta', 'phone' => '98765 43210', 'class_wanted' => 'Class 5', 'message' => 'Transport?'])
        ->assertRedirect('/admission-enquiry/rps');
    $e = Enquiry::withoutGlobalScopes()->sole();
    expect($e->institute_id)->toBe($this->school->id)->and($e->phone)->toBe('9876543210')->and($e->source)->toBe('website')
        ->and($e->notes)->toContain('Transport?');

    $this->actingAs($this->admin)->get('/admin/enquiries?status=due')->assertOk()->assertSee('Aarav Mehta')->assertSee('wa.me/919876543210', false);
    $this->post("/admin/enquiries/{$e->id}/note", ['note' => 'Will visit Saturday', 'next_follow_up' => today()->addDays(2)->toDateString()])->assertRedirect();
    expect($e->fresh()->status)->toBe('follow_up')->and($e->fresh()->notes)->toStartWith('['.now()->format('d M Y'));

    $this->post('/admin/enquiries', ['student_name' => 'Walk In', 'phone' => '9811111111', 'source' => 'walk_in'])->assertSessionHasNoErrors();
    expect(Enquiry::count())->toBe(2);

    // admit: the add-student drawer comes prefilled and the enquiry closes on save
    $this->get("/admin/users?role=student&add=1&enquiry={$e->id}&name=Aarav+Mehta")->assertOk()->assertSee('value="Aarav Mehta"', false);
    $this->post('/admin/users', [
        'role' => 'student', 'name' => 'Aarav Mehta', 'password' => 'secret123', 'password_confirmation' => 'secret123',
        'edu_class_id' => $this->class->id, 'section_id' => $this->sec->id, 'enquiry_id' => $e->id, 'list_role' => 'student',
    ])->assertSessionHasNoErrors();
    expect($e->fresh()->status)->toBe('admitted')->and($e->fresh()->admitted_user_id)->not->toBeNull();

    // a school without the module has no public form
    $this->get('/admission-enquiry/does-not-exist')->assertNotFound();
});

it('keeps an expense book with the month balance', function () {
    $this->actingAs($this->admin)->post('/admin/expenses', [
        'spent_on' => today()->toDateString(), 'category' => 'Rent', 'description' => 'Building rent', 'amount' => 12000,
        'payment_mode' => 'bank', 'bill' => UploadedFile::fake()->create('bill.pdf', 100, 'application/pdf'),
    ])->assertSessionHasNoErrors()->assertRedirect();
    $exp = Expense::sole();
    expect($exp->academic_session_id)->not->toBeNull();
    Storage::disk('private')->assertExists($exp->bill_path);

    $this->get('/admin/expenses')->assertOk()->assertSee('Building rent')->assertSee('₹12,000')->assertSee('Short this month');
    $this->get("/admin/expenses/{$exp->id}/bill")->assertOk();
    $this->get('/admin/expenses?export=1')->assertOk()->assertDownload('expenses-'.now()->format('Y-m').'.csv');

    $this->post('/admin/expenses', ['spent_on' => today()->addDay()->toDateString(), 'category' => 'Rent', 'description' => 'x', 'amount' => 5, 'payment_mode' => 'cash'])
        ->assertSessionHasErrors('spent_on');

    $this->delete("/admin/expenses/{$exp->id}")->assertRedirect();
    expect(Expense::count())->toBe(0);
    Storage::disk('private')->assertMissing($exp->bill_path);
});

it('hides the new modules when the plan leaves them out', function () {
    $plan = \App\Models\Plan::create(['name' => 'Basic', 'slug' => 'basic', 'price' => 0, 'modules' => ['fees']]);
    $this->school->update(['plan_id' => $plan->id]);

    $this->actingAs($this->admin)->get('/admin/enquiries')->assertRedirect();
    $this->get('/admin/expenses')->assertRedirect();
    $this->get('/admin/id-cards')->assertRedirect();
    auth()->logout();
    $this->get('/admission-enquiry/rps')->assertNotFound();
});
