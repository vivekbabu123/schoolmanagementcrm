<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\EduClass;
use App\Models\Section;
use Illuminate\Http\Request;

class ClassController extends Controller
{
    private function institute()
    {
        return auth()->user()->institute;
    }

    public function index()
    {
        $institute = $this->institute();
        $classes   = $institute->classes()->withCount('students')
                               ->with('sections')
                               ->get();

        return view('admin.classes.index', compact('institute', 'classes'));
    }

    public function create()
    {
        $institute = $this->institute();
        return view('admin.classes.create', compact('institute'));
    }

    public function store(Request $request)
    {
        $institute = $this->institute();

        $data = $request->validate([
            'name'        => ['required', 'string', 'max:100'],
            'description' => ['nullable', 'string', 'max:255'],
            'order'       => ['nullable', 'integer', 'min:0', 'max:255'],
        ]);

        $data['institute_id'] = $institute->id;
        $data['order']        = $data['order'] ?? 0;

        EduClass::create($data);

        return redirect()->route('admin.classes.index')
                         ->with('success', 'Class created successfully.');
    }

    public function show(EduClass $class)
    {
        $this->authorizeClass($class);

        $class->load(['sections' => function ($q) {
            $q->withCount('students');
        }]);
        $class->loadCount('students');

        $institute = $this->institute();
        return view('admin.classes.show', compact('institute', 'class'));
    }

    public function destroy(EduClass $class)
    {
        $this->authorizeClass($class);
        $class->delete();

        return redirect()->route('admin.classes.index')
                         ->with('success', 'Class deleted.');
    }

    // ── Section sub-actions ─────────────────────────────────────

    public function storeSection(Request $request, EduClass $class)
    {
        $this->authorizeClass($class);

        $data = $request->validate([
            'name'     => ['required', 'string', 'max:50'],
            'capacity' => ['nullable', 'integer', 'min:1', 'max:500'],
        ]);

        $data['edu_class_id'] = $class->id;
        Section::create($data);

        return back()->with('success', 'Section added successfully.');
    }

    public function destroySection(EduClass $class, Section $section)
    {
        $this->authorizeClass($class);
        $section->delete();

        return back()->with('success', 'Section removed.');
    }

    // ── Helper ─────────────────────────────────────────────────

    private function authorizeClass(EduClass $class): void
    {
        abort_if($class->institute_id !== $this->institute()->id, 403);
    }
}
