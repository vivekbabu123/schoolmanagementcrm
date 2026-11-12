<?php

namespace App\Http\Controllers;

use App\Enums\Role;
use App\Enums\Status;
use App\Models\AcademicSession;
use App\Models\Institute;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;

class RegisterController extends Controller
{
    public function showForm()
    {
        if (Auth::check()) {
            return redirect(Auth::user()->dashboardRoute());
        }

        return view('public.register');
    }

    public function store(Request $request)
    {
        $request->validate([
            'institute_name'  => ['required', 'string', 'max:255'],
            'institute_email' => ['required', 'email', 'unique:institutes,email'],
            'institute_phone' => ['nullable', 'string', 'max:20'],
            'name'            => ['required', 'string', 'max:255'],
            'email'           => ['required', 'email', 'unique:users,email'],
            'password'        => ['required', 'string', 'min:8', 'confirmed'],
        ], [
            'institute_email.unique' => 'This institute email is already registered.',
            'email.unique'           => 'This account email is already in use.',
        ]);

        $user = DB::transaction(function () use ($request) {
            $baseSlug = Str::slug($request->institute_name);
            $slug     = $baseSlug;
            $counter  = 1;
            while (Institute::where('slug', $slug)->exists()) {
                $slug = $baseSlug . '-' . $counter++;
            }

            $institute = Institute::create([
                'name'   => $request->institute_name,
                'slug'   => $slug,
                'email'  => $request->institute_email,
                'phone'  => $request->institute_phone,
                // New institutes wait for SuperAdmin approval before going
                // live - see AuthController::login() and EmailVerificationController.
                'status' => Status::Pending->value,
            ]);

            AcademicSession::createDefaultFor($institute->id);

            $user = User::create([
                'institute_id' => $institute->id,
                'name'         => $request->name,
                'email'        => $request->email,
                'password'     => Hash::make($request->password),
                'role'         => Role::Admin->value,
                'status'       => Status::Active->value,
            ]);

            Auth::login($user);

            return $user;
        });

        $user->sendEmailVerificationNotification();

        return redirect()
            ->route('verification.notice')
            ->with('success', 'Account created! Please verify your email to continue.');
    }
}
