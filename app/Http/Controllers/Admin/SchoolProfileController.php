<?php

declare(strict_types=1);

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Institute;
use App\Support\Phone;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\Rule;

// The school's own details - logo, address, affiliation, principal, bank
// and UPI - shown on the sidebar and printed on fee receipts.
class SchoolProfileController extends Controller
{
    public const BOARDS = ['CBSE', 'ICSE', 'State Board', 'IB', 'Cambridge (IGCSE)', 'NIOS', 'University affiliated', 'Other'];

    public function edit()
    {
        return view('admin.school.edit', ['institute' => auth()->user()->institute]);
    }

    public function update(Request $request)
    {
        $institute = auth()->user()->institute;

        $data = $request->validate([
            'name'              => ['required', 'string', 'max:255'],
            'tagline'           => ['nullable', 'string', 'max:150'],
            'logo'              => ['nullable', 'image', 'mimes:png,jpg,jpeg,webp', 'max:1024', 'dimensions:min_width=64,min_height=64'],
            'remove_logo'       => ['nullable', 'boolean'],
            'email'             => ['required', 'email', Rule::unique('institutes', 'email')->ignore($institute->id)],
            'phone'             => ['nullable', 'string', 'max:20', Phone::rule()],
            'alt_phone'         => ['nullable', 'string', 'max:20', Phone::rule()],
            'website'           => ['nullable', 'url', 'max:150'],
            'address'           => ['nullable', 'string', 'max:500'],
            'city'              => ['nullable', 'string', 'max:80'],
            'state'             => ['nullable', 'string', 'max:80'],
            'pincode'           => ['nullable', 'regex:/^\d{6}$/'],
            'board'             => ['nullable', 'string', 'max:60'],
            'affiliation_no'    => ['nullable', 'string', 'max:50'],
            'udise_code'        => ['nullable', 'regex:/^\d{11}$/'],
            'principal_name'    => ['nullable', 'string', 'max:255'],
            'established_year'  => ['nullable', 'integer', 'min:1800', 'max:'.now()->year],
            'receipt_prefix'    => ['nullable', 'regex:/^[A-Za-z0-9]{2,6}$/'],
            'bank_name'         => ['nullable', 'string', 'max:100'],
            'bank_account_name' => ['nullable', 'string', 'max:255'],
            'bank_account_no'   => ['nullable', 'regex:/^\d{6,18}$/'],
            'bank_ifsc'         => ['nullable', 'regex:/^[A-Za-z]{4}0[A-Za-z0-9]{6}$/'],
            'bank_branch'       => ['nullable', 'string', 'max:100'],
            'upi_id'            => ['nullable', 'regex:/^[\w.\-]{2,}@[A-Za-z]{2,}$/'],
            'gstin'             => ['nullable', 'regex:/^\d{2}[A-Za-z]{5}\d{4}[A-Za-z][A-Za-z\d]Z[A-Za-z\d]$/'],
        ], [
            'pincode.regex'         => 'The PIN code must be 6 digits.',
            'udise_code.regex'      => 'The UDISE code must be 11 digits.',
            'receipt_prefix.regex'  => 'The code must be 2 to 6 letters or numbers, e.g. RPS.',
            'bank_account_no.regex' => 'The account number must be 6 to 18 digits.',
            'bank_ifsc.regex'       => 'The IFSC looks wrong - it is 11 characters, e.g. SBIN0001234.',
            'upi_id.regex'          => 'The UPI ID looks wrong - e.g. school@okaxis.',
            'gstin.regex'           => 'The GSTIN looks wrong - it is 15 characters.',
            'logo.dimensions'       => 'The logo is too small - use at least 64 x 64 pixels.',
        ], [
            'bank_account_name' => 'account holder name', 'bank_account_no' => 'account number',
            'bank_ifsc' => 'IFSC', 'upi_id' => 'UPI ID', 'receipt_prefix' => 'school code',
        ]);

        foreach (['phone', 'alt_phone'] as $f) {
            $data[$f] = Phone::normalize($data[$f] ?? null);
        }
        foreach (['bank_ifsc', 'gstin', 'receipt_prefix'] as $f) {
            $data[$f] = isset($data[$f]) ? strtoupper($data[$f]) : null;
        }
        $data['upi_id'] = isset($data['upi_id']) ? strtolower($data['upi_id']) : null;

        $old = $institute->logo;
        if ($request->hasFile('logo')) {
            $data['logo'] = $request->file('logo')->store("logos/{$institute->id}", 'private');
        } elseif ($request->boolean('remove_logo')) {
            $data['logo'] = null;
        } else {
            unset($data['logo']);
        }
        unset($data['remove_logo']);

        $institute->update($data);

        if ($old && $old !== $institute->logo) {
            Storage::disk('private')->delete($old);
        }

        return redirect()->route('admin.school.edit')->with('success', 'School profile saved. It now shows on fee receipts.');
    }

    // Public on purpose: the logo goes on printed receipts and the login
    // page. Only the image is served, never another file.
    public function logo(Institute $institute)
    {
        abort_unless($institute->logo && Storage::disk('private')->exists($institute->logo), 404);

        return response()->file(Storage::disk('private')->path($institute->logo), [
            'Cache-Control' => 'public, max-age=604800',
        ]);
    }
}
