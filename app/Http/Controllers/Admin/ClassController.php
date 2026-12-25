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

    // One-click setup: the ticked standard classes, each with the chosen
    // sections. Classes that already exist (same name) are skipped.
    public function bulkStore(\Illuminate\Http\Request $request)
    {
        $institute = $this->institute();

        $data = $request->validate([
            'classes'   => ['required', 'array', 'min:1'],
            'classes.*' => ['string', 'max:100'],
            'sections'  => ['nullable', 'string', 'max:60'],
        ], ['classes.required' => 'Tick at least one class.']);

        $sections = collect(explode(',', (string) ($data['sections'] ?? '')))
            ->map(fn ($s) => strtoupper(trim($s)))->filter()->unique()->take(10)->values();
        $existing = EduClass::where('institute_id', $institute->id)->pluck('name')->map(fn ($n) => mb_strtolower($n));
        $order    = (int) EduClass::where('institute_id', $institute->id)->max('order');

        // Keep the template's order (Nursery before 1), whatever order the boxes were ticked in.
        $template = \App\Support\ClassTemplates::for($institute->type);
        $names    = collect($data['classes'])->map(fn ($n) => trim($n))->filter()->unique()
            ->sortBy(fn ($n) => ($i = array_search($n, $template, true)) === false ? 999 : $i)->values();

        $created = 0;
        \Illuminate\Support\Facades\DB::transaction(function () use ($names, $existing, $sections, $institute, &$order, &$created) {
            foreach ($names as $name) {
                if ($existing->contains(mb_strtolower($name))) {
                    continue;
                }
                $class = EduClass::create(['institute_id' => $institute->id, 'name' => $name, 'order' => min(255, ++$order)]);
                foreach ($sections as $section) {
                    Section::create(['edu_class_id' => $class->id, 'name' => $section]);
                }
                $created++;
            }
        });

        $withSections = $sections->isNotEmpty() ? ' with sections '.$sections->implode(', ') : '';

        return redirect()->route('admin.classes.index')->with('success', $created
            ? "{$created} ".str('class')->plural($created)." created{$withSections}. Next: assign a class teacher to each."
            : 'Those classes already exist.');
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
