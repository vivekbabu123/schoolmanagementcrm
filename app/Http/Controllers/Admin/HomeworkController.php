<?php

declare(strict_types=1);

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Concerns\ManagesHomework;
use App\Http\Controllers\Controller;
use App\Models\Homework;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

// The principal's view: what homework went to which class on a day, and
// which classes got none.
class HomeworkController extends Controller
{
    use ManagesHomework;

    public function index(Request $request)
    {
        $user = Auth::user();
        $date = rescue(fn () => Carbon::parse((string) $request->query('date', today()->toDateString()))->startOfDay(), today(), false);

        $classes  = $this->homeworkClasses($user);
        $homework = Homework::whereDate('assigned_on', $date)
            ->when($request->integer('class'), fn ($q, $id) => $q->where('edu_class_id', $id))
            ->with(['eduClass', 'section', 'teacher'])
            ->get()
            ->sortBy(fn ($h) => [$h->eduClass?->order, $h->section?->name, $h->subject]);

        $givenTo = $homework->pluck('edu_class_id')->unique();

        return view('admin.homework.index', [
            'date'      => $date,
            'homework'  => $homework,
            'byClass'   => $homework->groupBy('edu_class_id'),
            'classes'   => $classes,
            'withoutHw' => $date->isSunday() ? collect() : $classes->reject(fn ($c) => $givenTo->contains($c->id)),
            'subjects'  => $this->homeworkSubjects(),
        ]);
    }

    public function store(Request $request)
    {
        $hw = $this->storeHomework($request, Auth::user());

        return redirect()->route('admin.homework.index', ['date' => $hw->assigned_on->toDateString()])
            ->with('success', 'Homework given to '.$hw->load('eduClass', 'section')->classLabel().'.');
    }

    public function update(Request $request, Homework $homework)
    {
        $this->updateHomework($request, Auth::user(), $homework);

        return redirect()->route('admin.homework.index', ['date' => $homework->assigned_on->toDateString()])
            ->with('success', 'Homework updated.');
    }

    public function destroy(Homework $homework)
    {
        $date = $homework->assigned_on->toDateString();
        $this->destroyHomework(Auth::user(), $homework);

        return redirect()->route('admin.homework.index', ['date' => $date])->with('success', 'Homework removed.');
    }
}
