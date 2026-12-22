@extends('layouts.app')

@section('title', 'Edit User')
@section('page_title', 'Edit User')

@section('content')

    <nav aria-label="breadcrumb" class="mb-4">
        <ol class="breadcrumb">
            <li class="breadcrumb-item"><a href="{{ route('admin.dashboard') }}">Dashboard</a></li>
            <li class="breadcrumb-item"><a href="{{ route('admin.users.index') }}">Users</a></li>
            <li class="breadcrumb-item active">Edit {{ $user->name }}</li>
        </ol>
    </nav>

    <div class="row justify-content-center">
        <div class="col-lg-7">
            <div class="card border-0 shadow-sm">
                <div class="card-header bg-white border-bottom py-3 d-flex justify-content-between align-items-center">
                    <h6 class="fw-semibold mb-0">
                        <i class="bi bi-pencil-square me-2 text-primary"></i>Edit User
                    </h6>
                    <span class="role-pill role-pill-{{ $user->role->value }}">{{ $user->roleLabel() }}</span>
                </div>
                <div class="card-body p-4">

                    @if($errors->any())
                        <div class="alert alert-danger py-2 mb-4">
                            <ul class="mb-0 ps-3 small">
                                @foreach($errors->all() as $error)
                                    <li>{{ $error }}</li>
                                @endforeach
                            </ul>
                        </div>
                    @endif

                    <form method="POST" action="{{ route('admin.users.update', $user) }}">
                        @csrf
                        @method('PATCH')

                        <div class="mb-3">
                            <label class="form-label fw-medium">Full Name <span class="text-danger">*</span></label>
                            <input type="text" name="name"
                                   class="form-control @error('name') is-invalid @enderror"
                                   value="{{ old('name', $user->name) }}" required>
                            @error('name')<div class="invalid-feedback">{{ $message }}</div>@enderror
                        </div>

                        <div class="mb-3">
                            <label class="form-label fw-medium">Login ID <span class="text-danger">*</span></label>
                            <input type="text" name="username" maxlength="30" autocapitalize="characters"
                                   class="form-control @error('username') is-invalid @enderror"
                                   value="{{ old('username', $user->username) }}" required>
                            @error('username')<div class="invalid-feedback">{{ $message }}</div>@enderror
                            <div class="form-text">They can log in with this, their email or their mobile number.</div>
                        </div>

                        <div class="mb-3">
                            <label class="form-label fw-medium">Email Address</label>
                            <input type="email" name="email"
                                   class="form-control @error('email') is-invalid @enderror"
                                   value="{{ old('email', $user->email) }}" placeholder="Optional">
                            @error('email')<div class="invalid-feedback">{{ $message }}</div>@enderror
                        </div>

                        <div class="mb-4">
                            <label class="form-label fw-medium">Mobile Number</label>
                            <input type="tel" name="phone" inputmode="tel" maxlength="20"
                                   class="form-control @error('phone') is-invalid @enderror"
                                   value="{{ old('phone', $user->phone) }}" placeholder="10-digit mobile, e.g. 98765 43210">
                            @error('phone')<div class="invalid-feedback">{{ $message }}</div>@enderror
                            <div class="form-text">Used for SMS/WhatsApp alerts. +91, spaces and dashes are fine.</div>
                        </div>

                        @php $r = $user->role->value; @endphp
                        <div class="mb-4 p-3 rounded-3 border">
                            <div class="fw-semibold small mb-3 text-muted text-uppercase" style="letter-spacing:.06em;">
                                <i class="bi bi-card-text me-1"></i> {{ $r === 'student' ? 'Admission details' : 'Details' }}
                            </div>
                            <div class="row g-3">
                                @if($r === 'student')
                                    <div class="col-sm-6">
                                        <label class="form-label fw-medium small">Admission no.</label>
                                        <input type="text" name="admission_no" maxlength="30" class="form-control @error('admission_no') is-invalid @enderror" value="{{ old('admission_no', $user->admission_no) }}">
                                        @error('admission_no')<div class="invalid-feedback">{{ $message }}</div>@enderror
                                    </div>
                                    <div class="col-sm-6">
                                        <label class="form-label fw-medium small">Roll no.</label>
                                        <input type="text" name="roll_no" maxlength="10" class="form-control" value="{{ old('roll_no', $user->roll_no) }}">
                                    </div>
                                    <div class="col-sm-6">
                                        <label class="form-label fw-medium small">Date of birth</label>
                                        <input type="date" name="date_of_birth" class="form-control @error('date_of_birth') is-invalid @enderror" value="{{ old('date_of_birth', $user->date_of_birth?->format('Y-m-d')) }}">
                                        @error('date_of_birth')<div class="invalid-feedback">{{ $message }}</div>@enderror
                                    </div>
                                @endif
                                @if($r === 'teacher')
                                    <div class="col-sm-6">
                                        <label class="form-label fw-medium small">Subject</label>
                                        <input type="text" name="subject" list="subjectList" maxlength="100" class="form-control" value="{{ old('subject', $user->subject) }}">
                                        <datalist id="subjectList">@foreach(\App\Http\Requests\Admin\StoreUserRequest::SUBJECTS as $sub)<option value="{{ $sub }}">@endforeach</datalist>
                                    </div>
                                @endif
                                @if($r === 'employee')
                                    <div class="col-sm-6">
                                        <label class="form-label fw-medium small">Designation <span class="text-danger">*</span></label>
                                        <input type="text" name="designation" list="designationList" maxlength="60" required class="form-control @error('designation') is-invalid @enderror" value="{{ old('designation', $user->designation) }}">
                                        <datalist id="designationList">@foreach(\App\Http\Requests\Admin\StoreUserRequest::DESIGNATIONS as $d)<option value="{{ $d }}">@endforeach</datalist>
                                        @error('designation')<div class="invalid-feedback">{{ $message }}</div>@enderror
                                    </div>
                                @endif
                                @if($r !== 'parent')
                                    <div class="col-sm-6">
                                        <label class="form-label fw-medium small">Gender</label>
                                        <select name="gender" class="form-select">
                                            <option value="">—</option>
                                            @foreach(['male' => 'Male', 'female' => 'Female', 'other' => 'Other'] as $g => $gl)
                                                <option value="{{ $g }}" @selected(old('gender', $user->gender) === $g)>{{ $gl }}</option>
                                            @endforeach
                                        </select>
                                    </div>
                                @endif
                                @if($r === 'student')
                                    <div class="col-sm-6">
                                        <label class="form-label fw-medium small">Father's name</label>
                                        <input type="text" name="father_name" class="form-control" value="{{ old('father_name', $user->father_name) }}">
                                    </div>
                                    <div class="col-sm-6">
                                        <label class="form-label fw-medium small">Mother's name</label>
                                        <input type="text" name="mother_name" class="form-control" value="{{ old('mother_name', $user->mother_name) }}">
                                    </div>
                                @endif
                                @if(in_array($r, ['student', 'parent'], true))
                                    <div class="col-12">
                                        <label class="form-label fw-medium small">Address</label>
                                        <textarea name="address" rows="2" maxlength="500" class="form-control">{{ old('address', $user->address) }}</textarea>
                                    </div>
                                @endif
                            </div>
                        </div>

                        @if($user->isStudent())
                            <div class="mb-4 p-3 rounded-3 border bg-light">
                                <div class="fw-semibold small mb-3 text-muted text-uppercase" style="letter-spacing:.06em;">
                                    <i class="bi bi-mortarboard me-1"></i> Class & Parent
                                </div>
                                @if($classes->isEmpty())
                                    <p class="small text-muted mb-3">No classes yet. <a href="{{ route('admin.classes.index') }}">Create a class</a> first.</p>
                                @else
                                    <div class="row g-3 mb-2">
                                        <div class="col-md-6">
                                            <label class="form-label fw-medium small">Class</label>
                                            <select name="edu_class_id" id="classSelect" class="form-select @error('edu_class_id') is-invalid @enderror">
                                                <option value="">— Select Class —</option>
                                                @foreach($classes as $cls)
                                                    <option value="{{ $cls->id }}" @selected(old('edu_class_id', $user->edu_class_id) == $cls->id)>{{ $cls->name }}</option>
                                                @endforeach
                                            </select>
                                            @error('edu_class_id')<div class="invalid-feedback">{{ $message }}</div>@enderror
                                        </div>
                                        <div class="col-md-6">
                                            <label class="form-label fw-medium small">Section</label>
                                            <select name="section_id" id="sectionSelect" class="form-select @error('section_id') is-invalid @enderror"
                                                    data-selected="{{ old('section_id', $user->section_id) }}">
                                                <option value="">— Select Section —</option>
                                            </select>
                                            @error('section_id')<div class="invalid-feedback">{{ $message }}</div>@enderror
                                        </div>
                                    </div>
                                    <div class="form-text mb-3">
                                        Use this to correct a student's class or move them mid-session. Past attendance and bills stay as they were;
                                        for the year-end move of a whole class use <a href="{{ route('admin.promotion.index') }}">Promotion</a>.
                                    </div>
                                @endif

                                <label class="form-label fw-medium small">Parent / Guardian</label>
                                @if($guardians->isEmpty())
                                    <p class="small text-muted mb-0">
                                        No parent accounts yet. <a href="{{ route('admin.users.index', ['role' => 'parent', 'add' => 1]) }}">Add the parent</a>, then come back here to link them.
                                    </p>
                                @else
                                    <select name="guardian_id" class="form-select @error('guardian_id') is-invalid @enderror">
                                        <option value="">— No Guardian —</option>
                                        @foreach($guardians as $g)
                                            <option value="{{ $g->id }}" @selected(old('guardian_id', $user->guardian_id) == $g->id)>
                                                {{ $g->name }} — {{ $g->phone ? \App\Support\Phone::format($g->phone) : ($g->email ?: $g->username) }}
                                            </option>
                                        @endforeach
                                    </select>
                                    @error('guardian_id')<div class="invalid-feedback">{{ $message }}</div>@enderror
                                @endif
                            </div>
                        @endif

                        @if($user->isGuardian())
                            <div class="mb-4 p-3 rounded-3 border bg-light">
                                <div class="fw-semibold small mb-2 text-muted text-uppercase" style="letter-spacing:.06em;">
                                    <i class="bi bi-people me-1"></i> Linked Children ({{ $user->children->count() }})
                                </div>
                                @forelse($user->children as $child)
                                    <div class="small mb-1">
                                        <a href="{{ route('admin.users.edit', $child) }}">{{ $child->name }}</a>
                                        <span class="text-muted">· {{ $child->eduClass?->name ?? 'No class' }}</span>
                                    </div>
                                @empty
                                    <p class="small text-muted mb-0">No children linked yet. Open a student's Edit page and choose this parent.</p>
                                @endforelse
                            </div>
                        @endif

                        <div class="d-flex gap-2">
                            <button type="submit" class="btn btn-primary px-4">
                                <i class="bi bi-check-lg me-1"></i>Save Changes
                            </button>
                            <a href="{{ route('admin.users.index') }}" class="btn btn-outline-secondary">Cancel</a>
                        </div>
                    </form>
                </div>
            </div>

            <div class="card border-0 shadow-sm mt-4">
                <div class="card-header bg-white border-bottom py-3">
                    <h6 class="fw-semibold mb-0">
                        <i class="bi bi-key me-2 text-warning"></i>Reset Password
                    </h6>
                </div>
                <div class="card-body p-4">
                    @if(session('success') && str_contains(session('success'), 'Password for'))
                        <div class="alert alert-success py-2 small mb-3">{{ session('success') }}</div>
                    @endif
                    <p class="text-muted small mb-3">
                        For users who forgot their password and can't use the email reset link.
                        They will be signed out of all devices.
                    </p>
                    <form method="POST" action="{{ route('admin.users.password', $user) }}" id="password" style="scroll-margin-top:90px">
                        @csrf
                        @method('PUT')
                        <div class="row g-2 mb-3">
                            <div class="col-md-6">
                                <input type="password" name="password" class="form-control @error('password') is-invalid @enderror"
                                       placeholder="New password (min 8)" minlength="8" required autocomplete="new-password">
                                @error('password')<div class="invalid-feedback">{{ $message }}</div>@enderror
                            </div>
                            <div class="col-md-6">
                                <input type="password" name="password_confirmation" class="form-control"
                                       placeholder="Confirm new password" minlength="8" required autocomplete="new-password">
                            </div>
                        </div>
                        <button type="submit" class="btn btn-warning px-4"
                                onclick="return confirm('Reset the password for {{ addslashes($user->name) }}?')">
                            <i class="bi bi-key me-1"></i>Reset Password
                        </button>
                    </form>
                </div>
            </div>
        </div>
    </div>

@endsection

@if($user->isStudent() && $classes->isNotEmpty())
@push('scripts')
<script>
(function () {
    const sectionsData = @json($classes->mapWithKeys(fn($c) => [$c->id => $c->sections->map(fn($s) => ['id' => $s->id, 'name' => $s->name])]));
    const classSelect  = document.getElementById('classSelect');
    const secSelect    = document.getElementById('sectionSelect');
    let selected       = secSelect.dataset.selected;

    function populateSections() {
        secSelect.innerHTML = '<option value="">— Select Section —</option>';
        (sectionsData[classSelect.value] || []).forEach(s => {
            const opt = document.createElement('option');
            opt.value = s.id;
            opt.textContent = s.name;
            if (String(s.id) === String(selected)) opt.selected = true;
            secSelect.appendChild(opt);
        });
        selected = null; // only pre-select on first render
    }

    classSelect.addEventListener('change', populateSections);
    populateSections();
})();
</script>
@endpush
@endif
