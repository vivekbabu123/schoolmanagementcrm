<?php

declare(strict_types=1);

namespace App\Http\Controllers\Admin;

use App\Enums\Role;
use App\Http\Controllers\Controller;
use App\Models\EduClass;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Storage;

// Printable ID cards (9 per A4 sheet) and school certificates
// (bonafide, character, transfer) on the school letterhead.
class IdCardController extends Controller
{
    public const CERTIFICATES = [
        'bonafide'  => 'Bonafide Certificate',
        'character' => 'Character Certificate',
        'transfer'  => 'Transfer Certificate',
    ];

    public function index(Request $request)
    {
        $classes = $this->classes();
        [$people, $title] = $this->people($request, $classes);

        return view('admin.id-cards.index', compact('classes', 'people', 'title'));
    }

    public function print(Request $request)
    {
        [$people, $title] = $this->people($request, $this->classes());
        abort_if($people->isEmpty(), 404);

        return view('admin.id-cards.print', [
            'people' => $people, 'title' => $title, 'school' => Auth::user()->institute,
            'session' => \App\Models\AcademicSession::currentFor(Auth::user()->institute_id),
        ]);
    }

    public function photo(Request $request, User $user)
    {
        $request->validate(['photo' => ['required', 'image', 'mimes:jpg,jpeg,png,webp', 'max:2048']]);
        abort_unless((int) $user->institute_id === (int) Auth::user()->institute_id, 404);

        if ($user->photo) {
            Storage::disk('private')->delete($user->photo);
        }
        $user->forceFill(['photo' => $request->file('photo')->store('photos/'.$user->institute_id, 'private')])->save();

        return back()->with('success', "Photo saved for {$user->name}.");
    }

    // Anyone in the same school who is logged in (cards, profile pages).
    public function showPhoto(User $user)
    {
        $viewer = Auth::user();
        abort_unless($user->photo && ($viewer->isSuperAdmin() || (int) $viewer->institute_id === (int) $user->institute_id), 404);
        abort_unless(Storage::disk('private')->exists($user->photo), 404);

        return Storage::disk('private')->response($user->photo, null, ['Cache-Control' => 'private, max-age=86400']);
    }

    public function certificate(Request $request, User $user)
    {
        abort_unless($user->role === Role::Student, 404);
        $type = $request->query('type', 'bonafide');
        abort_unless(isset(self::CERTIFICATES[$type]), 404);

        $user->load(['eduClass', 'section', 'guardian']);
        $school = Auth::user()->institute;

        return view('admin.id-cards.certificate', [
            'student' => $user, 'school' => $school, 'type' => $type,
            'title'   => self::CERTIFICATES[$type],
            'session' => \App\Models\AcademicSession::currentFor($school->id),
            'number'  => strtoupper(substr($type, 0, 2)).'/'.now()->format('Y').'/'.str_pad((string) $user->id, 4, '0', STR_PAD_LEFT),
            'leaving' => $request->query('leaving'),
            'reason'  => mb_substr((string) $request->query('reason', ''), 0, 120),
            'conduct' => mb_substr((string) $request->query('conduct', 'Good'), 0, 40),
            'dues'    => \App\Models\FeeCollection::withoutGlobalScopes()->where('student_id', $user->id)
                ->whereIn('status', ['pending', 'partial'])->where('due_date', '<=', today())->get()->sum(fn ($b) => $b->balance()),
        ]);
    }

    private function classes()
    {
        return EduClass::with('sections')->orderBy('order')->orderBy('name')->get();
    }

    // ?class=ID[&section=ID] for students, ?staff=1 for teachers + employees
    private function people(Request $request, $classes): array
    {
        if ($request->boolean('staff')) {
            return [User::whereIn('role', [Role::Teacher->value, Role::Employee->value])
                ->where('status', 'active')->orderBy('role')->orderBy('name')->get(), 'Staff'];
        }

        $class = $classes->firstWhere('id', (int) $request->query('class'));
        if (! $class) {
            return [collect(), null];
        }
        $section = $class->sections->firstWhere('id', (int) $request->query('section'));

        $people = User::with(['eduClass', 'section', 'guardian'])
            ->where('role', Role::Student->value)->where('status', 'active')
            ->where('edu_class_id', $class->id)
            ->when($section, fn ($q) => $q->where('section_id', $section->id))
            ->orderByRaw('CAST(roll_no AS UNSIGNED)')->orderBy('name')->get();

        return [$people, trim($class->name.' '.($section?->name ?? ''))];
    }
}
