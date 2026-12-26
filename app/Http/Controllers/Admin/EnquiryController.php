<?php

declare(strict_types=1);

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\EduClass;
use App\Models\Enquiry;
use App\Models\Institute;
use App\Support\Modules;
use App\Support\Phone;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Validation\Rule;

// Admission enquiries: walk-ins, calls and the public enquiry form,
// with follow-up dates so no interested parent is forgotten.
class EnquiryController extends Controller
{
    public function index(Request $request)
    {
        $status = $request->query('status');
        $q      = trim((string) $request->query('q'));

        $counts = Enquiry::selectRaw('status, count(*) as n')->groupBy('status')->pluck('n', 'status');
        $due    = Enquiry::whereIn('status', ['new', 'follow_up', 'visited'])->whereDate('next_follow_up', '<=', today())->count();

        $enquiries = Enquiry::with(['creator', 'admitted'])
            ->when($status === 'due', fn ($w) => $w->whereIn('status', ['new', 'follow_up', 'visited'])->whereDate('next_follow_up', '<=', today()))
            ->when($status && isset(Enquiry::STATUSES[$status]), fn ($w) => $w->where('status', $status))
            ->when(! $status, fn ($w) => $w->whereIn('status', ['new', 'follow_up', 'visited']))
            ->when($q !== '', fn ($w) => $w->where(fn ($x) => $x->where('student_name', 'like', "%{$q}%")
                ->orWhere('parent_name', 'like', "%{$q}%")->orWhere('phone', 'like', "%{$q}%")))
            ->orderByRaw('next_follow_up is null')->orderBy('next_follow_up')->latest()
            ->paginate(30)->withQueryString();

        $classes = EduClass::orderBy('order')->orderBy('name')->pluck('name');
        $school  = Auth::user()->institute;

        return view('admin.enquiries.index', compact('enquiries', 'counts', 'due', 'status', 'classes', 'school', 'q'));
    }

    public function store(Request $request)
    {
        $data = $this->validated($request);
        $data['created_by'] = Auth::id();
        $data['status'] ??= 'new';
        $enquiry = new Enquiry($data);
        if ($request->filled('note')) {
            $enquiry->addNote($request->note, Auth::user());
        }
        $enquiry->save();

        return back()->with('success', "Enquiry for {$enquiry->student_name} saved.");
    }

    public function update(Request $request, Enquiry $enquiry)
    {
        $data = $this->validated($request, true);
        $enquiry->fill($data);
        if ($request->filled('note')) {
            $enquiry->addNote($request->note, Auth::user());
        }
        if (! $enquiry->isOpen()) {
            $enquiry->next_follow_up = null;
        }
        $enquiry->save();

        return back()->with('success', "Enquiry for {$enquiry->student_name} updated.");
    }

    // Quick "called today" from the list: note + next date + status.
    public function note(Request $request, Enquiry $enquiry)
    {
        $data = $request->validate([
            'note'           => ['required', 'string', 'max:300'],
            'next_follow_up' => ['nullable', 'date', 'after_or_equal:today'],
            'status'         => ['nullable', Rule::in(array_keys(Enquiry::STATUSES))],
        ]);
        $enquiry->addNote($data['note'], Auth::user());
        $enquiry->status = $data['status'] ?? ($enquiry->status === 'new' ? 'follow_up' : $enquiry->status);
        $enquiry->next_follow_up = $enquiry->isOpen() ? ($data['next_follow_up'] ?? null) : null;
        $enquiry->save();

        return back()->with('success', 'Follow-up saved.');
    }

    public function destroy(Enquiry $enquiry)
    {
        $enquiry->delete();

        return back()->with('success', 'Enquiry deleted.');
    }

    // ── Public form: /admission-enquiry/{slug} ──────────────────────

    public function publicForm(Institute $institute)
    {
        abort_unless($this->formOpen($institute), 404);

        $classes = EduClass::withoutGlobalScopes()->where('institute_id', $institute->id)->orderBy('order')->orderBy('name')->pluck('name');

        return view('public.enquiry', ['school' => $institute, 'classes' => $classes]);
    }

    public function publicStore(Request $request, Institute $institute)
    {
        abort_unless($this->formOpen($institute), 404);
        if ($request->filled('website')) { // honeypot
            return back()->with('success', 'Thank you!');
        }

        $data = $request->validate([
            'student_name' => ['required', 'string', 'max:100'],
            'parent_name'  => ['required', 'string', 'max:100'],
            'phone'        => ['required', 'string', 'max:20'],
            'class_wanted' => ['nullable', 'string', 'max:40'],
            'message'      => ['nullable', 'string', 'max:500'],
        ]);
        $phone = Phone::normalize($data['phone']);
        if (! $phone) {
            return back()->withInput()->withErrors(['phone' => 'Enter a valid 10-digit mobile number.']);
        }

        $exists = Enquiry::withoutGlobalScopes()->where('institute_id', $institute->id)->where('phone', $phone)
            ->where('student_name', $data['student_name'])->whereIn('status', ['new', 'follow_up', 'visited'])->first();

        $enquiry = $exists ?? new Enquiry([
            'student_name' => $data['student_name'], 'parent_name' => $data['parent_name'], 'phone' => $phone,
            'class_wanted' => $data['class_wanted'] ?? null, 'source' => 'website', 'status' => 'new',
            'next_follow_up' => today(),
        ]);
        $enquiry->institute_id = $institute->id;
        $enquiry->addNote('Website form'.(! empty($data['message']) ? ': '.$data['message'] : ''));
        $enquiry->save();

        return redirect()->route('enquiry-form.show', $institute)->with('success', "Thank you, {$data['parent_name']}! {$institute->name} will call you soon.");
    }

    private function formOpen(Institute $institute): bool
    {
        return $institute->isActive() && ! $institute->planExpired() && Modules::availableTo($institute, 'enquiries');
    }

    private function validated(Request $request, bool $update = false): array
    {
        $data = $request->validate([
            'student_name'   => ['required', 'string', 'max:100'],
            'parent_name'    => ['nullable', 'string', 'max:100'],
            'phone'          => ['required', 'string', 'max:20'],
            'email'          => ['nullable', 'email', 'max:150'],
            'class_wanted'   => ['nullable', 'string', 'max:40'],
            'source'         => ['nullable', Rule::in(array_keys(Enquiry::SOURCES))],
            'status'         => [$update ? 'required' : 'nullable', Rule::in(array_keys(Enquiry::STATUSES))],
            'next_follow_up' => ['nullable', 'date'],
            'note'           => ['nullable', 'string', 'max:300'],
        ]);
        $data['phone'] = Phone::normalize($data['phone']) ?? preg_replace('/\D/', '', $data['phone']);
        unset($data['note']);

        return $data;
    }
}
