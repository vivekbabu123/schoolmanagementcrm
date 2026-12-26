<?php

declare(strict_types=1);

namespace App\Http\Controllers\Teacher;

use App\Http\Controllers\Concerns\ManagesHomework;
use App\Http\Controllers\Controller;
use App\Models\Homework;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class HomeworkController extends Controller
{
    use ManagesHomework;

    // The teacher's own diary, newest day first.
    public function index(Request $request)
    {
        $user = Auth::user();

        $homework = Homework::where('created_by', $user->id)
            ->when($request->integer('class'), fn ($q, $id) => $q->where('edu_class_id', $id))
            ->with(['eduClass', 'section'])
            ->orderByDesc('assigned_on')->latest()
            ->paginate(30)->withQueryString();

        return view('teacher.homework.index', [
            'homework' => $homework,
            'days'     => $homework->getCollection()->groupBy(fn ($h) => $h->assigned_on->toDateString()),
            'classes'  => $this->homeworkClasses($user),
            'subjects' => $this->homeworkSubjects(),
            'given'    => Homework::where('created_by', $user->id)->whereDate('assigned_on', today())->count(),
        ]);
    }

    public function store(Request $request)
    {
        $hw = $this->storeHomework($request, Auth::user());

        return redirect()->route('teacher.homework.index')
            ->with('success', 'Homework given to '.$hw->load('eduClass', 'section')->classLabel().'. Students and parents can see it now.');
    }

    public function update(Request $request, Homework $homework)
    {
        $this->updateHomework($request, Auth::user(), $homework);

        return redirect()->route('teacher.homework.index')->with('success', 'Homework updated.');
    }

    public function destroy(Homework $homework)
    {
        $this->destroyHomework(Auth::user(), $homework);

        return redirect()->route('teacher.homework.index')->with('success', 'Homework removed.');
    }
}
