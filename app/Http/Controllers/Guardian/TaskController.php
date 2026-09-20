<?php
namespace App\Http\Controllers\Guardian;

use App\Http\Controllers\Controller;
use App\Models\ParentTask;
use Illuminate\Support\Facades\Auth;

class TaskController extends Controller
{
    public function index()
    {
        $tasks = ParentTask::where('guardian_id', Auth::id())
            ->with(['student','teacher'])
            ->orderByRaw("status = 'completed'")
            ->orderByRaw("due_date is null")
            ->orderBy('due_date')
            ->latest('created_at')
            ->get();

        return view('guardian.tasks.index', compact('tasks'));
    }

    public function complete(ParentTask $task)
    {
        abort_if($task->guardian_id !== Auth::id(), 403);

        $task->update([
            'status'       => 'completed',
            'completed_at' => now(),
        ]);

        return redirect()->route('guardian.tasks.index')->with('success', 'Task marked as completed.');
    }
}
