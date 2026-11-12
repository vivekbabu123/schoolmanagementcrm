<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\StoreEduClassRequest;
use App\Http\Requests\Admin\StoreSectionRequest;
use App\Models\EduClass;
use App\Models\Section;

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

    public function store(StoreEduClassRequest $request)
    {
        $institute = $this->institute();

        $data = $request->validated();

        $data['institute_id'] = $institute->id;
        $data['order']        = $data['order'] ?? 0;

        EduClass::create($data);

        return redirect()->route('admin.classes.index')
                         ->with('success', 'Class created successfully.');
    }

    public function show(EduClass $class)
    {
        $this->authorizeClass($class);

        $class->load(['classTeacher', 'sections' => function ($q) {
            $q->withCount('students')->with('classTeacher');
        }]);
        $class->loadCount('students');

        $institute = $this->institute();
        $teachers  = \App\Models\User::where('institute_id', $institute->id)
            ->where('role', \App\Enums\Role::Teacher->value)->orderBy('name')->get(['id', 'name']);

        return view('admin.classes.show', compact('institute', 'class', 'teachers'));
    }

    public function destroy(EduClass $class)
    {
        $this->authorizeClass($class);
        $class->delete();

        return redirect()->route('admin.classes.index')
                         ->with('success', 'Class deleted.');
    }

    // ── Section sub-actions ─────────────────────────────────────

    // Assign (or clear) the class teacher of a section, or of the whole
    // class when no section_id is given.
    public function assignClassTeacher(\Illuminate\Http\Request $request, EduClass $class)
    {
        $this->authorizeClass($class);

        $data = $request->validate([
            'section_id' => ['nullable', \Illuminate\Validation\Rule::exists('sections', 'id')->where('edu_class_id', $class->id)],
            'teacher_id' => ['nullable', \Illuminate\Validation\Rule::exists('users', 'id')
                ->where('institute_id', $class->institute_id)
                ->where('role', \App\Enums\Role::Teacher->value)
                ->whereNull('deleted_at')],
        ], ['teacher_id.exists' => 'Please choose a teacher from this institute.']);

        $target = ! empty($data['section_id']) ? Section::findOrFail($data['section_id']) : $class;
        $target->update(['class_teacher_id' => $data['teacher_id'] ?? null]);

        $where = $target instanceof Section ? "{$class->name} - {$target->name}" : $class->name;
        $who   = $target->classTeacher?->name;

        return back()->with('success', $who ? "{$who} is now class teacher of {$where}." : "Class teacher removed from {$where}.");
    }

    public function storeSection(StoreSectionRequest $request, EduClass $class)
    {
        $this->authorizeClass($class);

        $data = $request->validated();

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
