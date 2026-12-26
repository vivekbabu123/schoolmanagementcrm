<?php

declare(strict_types=1);

namespace App\Http\Controllers\Student;

use App\Http\Controllers\Controller;
use App\Models\Homework;
use Illuminate\Support\Facades\Auth;

class HomeworkController extends Controller
{
    // The class diary for the last month, newest day first.
    public function index()
    {
        $student  = Auth::user();
        $homework = Homework::forStudent($student)
            ->whereDate('assigned_on', '>=', today()->subDays(30))
            ->with(['teacher', 'eduClass', 'section'])
            ->orderByDesc('assigned_on')->latest()
            ->get();

        return view('student.homework.index', [
            'student' => $student,
            'days'    => $homework->groupBy(fn ($h) => $h->assigned_on->toDateString()),
            'dueSoon' => $homework->filter(fn ($h) => $h->due_date && $h->due_date->between(today(), today()->addDay()))->values(),
        ]);
    }
}
