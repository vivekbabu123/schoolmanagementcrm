<?php

namespace App\Http\Controllers\SuperAdmin;

use App\Http\Controllers\Controller;
use App\Models\Institute;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class InstituteController extends Controller
{
    public function index()
    {
        $institutes = Institute::withCount(['admins', 'teachers', 'students', 'employees'])
            ->latest()
            ->paginate(10);

        return view('superadmin.institutes.index', compact('institutes'));
    }

    public function show(Institute $institute)
    {
        $institute->loadCount(['admins', 'teachers', 'students', 'employees', 'guardians']);
        $admins = $institute->admins()->latest()->get();

        return view('superadmin.institutes.show', compact('institute', 'admins'));
    }

    public function edit(Institute $institute)
    {
        return view('superadmin.institutes.edit', compact('institute'));
    }

    public function update(Request $request, Institute $institute)
    {
        $data = $request->validate([
            'name'   => ['required', 'string', 'max:255'],
            'type'   => ['required', 'in:school,college,coaching,university'],
            'email'  => ['required', 'email', Rule::unique('institutes', 'email')->ignore($institute->id)],
            'phone'  => ['nullable', 'string', 'max:20'],
            'status' => ['required', 'in:active,inactive'],
        ]);

        $institute->update($data);

        return redirect()
            ->route('superadmin.institutes.show', $institute)
            ->with('success', 'Institute updated successfully!');
    }

    public function destroy(Institute $institute)
    {
        $institute->delete();

        return redirect()
            ->route('superadmin.institutes.index')
            ->with('success', 'Institute deleted successfully!');
    }
}
