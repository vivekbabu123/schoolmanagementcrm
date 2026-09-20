<?php
namespace App\Http\Controllers\Teacher;

use App\Enums\Role;
use App\Http\Controllers\Controller;
use App\Models\EduClass;
use App\Models\ParentTask;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class TaskController extends Controller
{
    public function index()
    {
        $institute = Auth::user()->institute;

        $tasks = ParentTask::where('institute_id', $institute->id)
            ->where('created_by', Auth::id())
            ->with(['student.eduClass','guardian'])
            ->latest()
            ->paginate(20);

        $classes = EduClass::where('institute_id', $institute->id)
            ->orderBy('order')
            ->with(['students' => fn($q) => $q->whereNotNull('guardian_id')->orderBy('name')])
            ->get();

        return view('teacher.tasks.index', compact('tasks','classes','institute'));
    }

    public function store(Request $request)
    {
        $institute = Auth::user()->institute;

        $data = $request->validate([
            'student_id'  => ['required','exists:users,id'],
            'title'       => ['required','string','max:255'],
            'description' => ['nullable','string','max:2000'],
            'due_date'    => ['nullable','date'],
            'priority'    => ['required','in:low,medium,high'],
        ]);

        $student = User::where('id', $data['student_id'])
            ->where('institute_id', $institute->id)
            ->where('role', Role::Student->value)
            ->first();

        abort_if(!$student, 404, 'Student not found.');
        abort_if(!$student->guardian_id, 422, 'This student has no parent/guardian linked to their account.');

        ParentTask::create([
            'institute_id' => $institute->id,
            'created_by'   => Auth::id(),
            'student_id'   => $student->id,
            'guardian_id'  => $student->guardian_id,
            'title'        => $data['title'],
            'description'  => $data['description'] ?? null,
            'due_date'     => $data['due_date'] ?? null,
            'priority'     => $data['priority'],
        ]);

        return redirect()->route('teacher.tasks.index')->with('success', 'Task assigned to parent.');
    }

    public function destroy(ParentTask $task)
    {
        $this->authorize('delete', $task);
        $task->delete();
        return redirect()->route('teacher.tasks.index')->with('success', 'Task removed.');
    }
}
