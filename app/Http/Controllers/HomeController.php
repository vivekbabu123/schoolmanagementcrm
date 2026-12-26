<?php

namespace App\Http\Controllers;

use Illuminate\Support\Facades\Auth;

class HomeController extends Controller
{
    public function index()
    {
        if (Auth::check()) {
            return redirect(Auth::user()->dashboardRoute());
        }

        // Pricing comes straight from the SuperAdmin's Plans, so the
        // website never promises more than the plans really give.
        $plans = \App\Models\Plan::orderByRaw('price IS NULL')->orderBy('price')
            ->orderByRaw('max_students IS NULL')->orderBy('max_students')->get();

        return view('public.home', compact('plans'));
    }
}
