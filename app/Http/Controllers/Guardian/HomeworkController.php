<?php

declare(strict_types=1);

namespace App\Http\Controllers\Guardian;

use App\Http\Controllers\Controller;
use App\Models\Homework;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class HomeworkController extends Controller
{
    // One child's class diary; a parent with several children switches
    // between them with the tabs on top.
    public function index(Request $request)
    {
        $children = Auth::user()->children()->with(['eduClass', 'section'])->get();
        $child    = $children->firstWhere('id', $request->integer('child')) ?? $children->first();

        $homework = $child
            ? Homework::forStudent($child)
                ->whereDate('assigned_on', '>=', today()->subDays(30))
                ->with(['teacher', 'eduClass', 'section'])
                ->orderByDesc('assigned_on')->latest()
                ->get()
            : collect();

        return view('guardian.homework.index', [
            'children' => $children,
            'child'    => $child,
            'days'     => $homework->groupBy(fn ($h) => $h->assigned_on->toDateString()),
            'dueSoon'  => $homework->filter(fn ($h) => $h->due_date && $h->due_date->between(today(), today()->addDay()))->values(),
        ]);
    }
}
