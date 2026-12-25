<?php

use App\Enums\Role;
use App\Models\Institute;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;

uses(RefreshDatabase::class);

beforeEach(function () {
    Storage::fake('private');
    $this->school = Institute::create([
        'name' => 'Raj Public School', 'type' => 'school', 'slug' => 'rps',
        'email' => 'office@rps.test', 'status' => 'active',
    ]);
    $this->admin = User::create([
        'institute_id' => $this->school->id, 'name' => 'Admin', 'password' => 'secret123',
        'role' => Role::Admin->value, 'status' => 'active', 'email_verified_at' => now(),
    ]);
    $this->valid = [
        'name' => 'Raj Public School', 'email' => 'office@rps.test', 'address' => '12 Station Road',
        'city' => 'Patna', 'state' => 'Bihar', 'pincode' => '800001', 'board' => 'CBSE',
        'bank_name' => 'State Bank of India', 'bank_account_no' => '12345678901', 'bank_ifsc' => 'sbin0001234',
        'upi_id' => 'RPS@okaxis', 'receipt_prefix' => 'rps',
    ];
});

it('saves the school profile and logo, and shows the logo', function () {
    $this->actingAs($this->admin)->get('/admin/school-profile')->assertOk()->assertSee('Bank &amp; UPI for fees', false);

    $this->actingAs($this->admin)->put('/admin/school-profile', $this->valid + [
        'logo' => UploadedFile::fake()->image('logo.png', 200, 200),
    ])->assertRedirect('/admin/school-profile')->assertSessionHasNoErrors();

    $school = $this->school->fresh();
    expect($school->bank_ifsc)->toBe('SBIN0001234')
        ->and($school->upi_id)->toBe('rps@okaxis')
        ->and($school->receipt_prefix)->toBe('RPS')
        ->and($school->fullAddress())->toBe('12 Station Road, Patna, Bihar - 800001')
        ->and($school->hasBankDetails())->toBeTrue();
    Storage::disk('private')->assertExists($school->logo);

    $this->get($school->logoUrl())->assertOk();
    $this->actingAs($this->admin)->get('/admin/dashboard')->assertSee($school->logoUrl(), false);
});

it('replaces and removes the logo file', function () {
    $this->actingAs($this->admin)->put('/admin/school-profile', $this->valid + ['logo' => UploadedFile::fake()->image('a.png', 100, 100)]);
    $first = $this->school->fresh()->logo;

    $this->actingAs($this->admin)->put('/admin/school-profile', $this->valid + ['logo' => UploadedFile::fake()->image('b.png', 100, 100)]);
    Storage::disk('private')->assertMissing($first);

    $this->actingAs($this->admin)->put('/admin/school-profile', $this->valid + ['remove_logo' => 1]);
    expect($this->school->fresh()->logo)->toBeNull();
});

it('rejects a wrong IFSC, PIN code and UPI ID', function () {
    $this->actingAs($this->admin)->put('/admin/school-profile', array_merge($this->valid, [
        'bank_ifsc' => 'SBI123', 'pincode' => '8000', 'upi_id' => 'not-a-upi',
    ]))->assertSessionHasErrors(['bank_ifsc', 'pincode', 'upi_id']);
});

it('is only for the school admin', function () {
    $teacher = User::create([
        'institute_id' => $this->school->id, 'name' => 'Teacher', 'password' => 'secret123',
        'role' => Role::Teacher->value, 'status' => 'active', 'email_verified_at' => now(),
    ]);

    $this->actingAs($teacher)->get('/admin/school-profile')->assertRedirect();
    $this->actingAs($teacher)->put('/admin/school-profile', $this->valid)->assertRedirect();
    expect($this->school->fresh()->bank_ifsc)->toBeNull();
});
