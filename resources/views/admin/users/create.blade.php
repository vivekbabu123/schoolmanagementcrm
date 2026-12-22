@extends('layouts.app')

@php
    $roleOptions = [
        ['value' => 'teacher',  'label' => 'Teacher',  'icon' => 'bi-person-workspace', 'color' => 'success'],
        ['value' => 'student',  'label' => 'Student',  'icon' => 'bi-mortarboard',      'color' => 'primary'],
        ['value' => 'employee', 'label' => 'Employee', 'icon' => 'bi-briefcase',        'color' => 'warning'],
        ['value' => 'parent',   'label' => 'Parent',   'icon' => 'bi-people',           'color' => 'info'],
    ];
    // Opened from "Add Teacher", "Add Student"... in the menu: that role only.
    $fixedRole = collect($roleOptions)->firstWhere('value', request('role'));
    $pageTitle = $fixedRole ? 'Add '.$fixedRole['label'] : 'Add User';
@endphp

@section('title', $pageTitle)
@section('page_title', $pageTitle)

@section('content')

    <nav aria-label="breadcrumb" class="mb-4">
        <ol class="breadcrumb">
            <li class="breadcrumb-item"><a href="{{ route('admin.dashboard') }}">Dashboard</a></li>
            <li class="breadcrumb-item"><a href="{{ route('admin.users.index') }}">Users</a></li>
            <li class="breadcrumb-item active">{{ $pageTitle }}</li>
        </ol>
    </nav>

    <div class="row justify-content-center">
        <div class="col-lg-7">
            <div class="card border-0 shadow-sm">
                <div class="card-header bg-white border-bottom py-3">
                    <h6 class="fw-semibold mb-0">
                        @if($fixedRole)
                            <i class="bi {{ $fixedRole['icon'] }} me-2 text-{{ $fixedRole['color'] }}"></i>Add New {{ $fixedRole['label'] }}
                        @else
                            <i class="bi bi-person-plus me-2 text-primary"></i>Add New User
                        @endif
                    </h6>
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

                    <form method="POST" action="{{ route('admin.users.store') }}">
                        @csrf

                        {{-- Role Selection (hidden when the role came from the menu) --}}
                        @if($fixedRole)
                            <input type="radio" class="d-none" name="role" value="{{ $fixedRole['value'] }}" checked>
                        @endif
                        <div class="mb-4 {{ $fixedRole ? 'd-none' : '' }}">
                            <label class="form-label fw-medium">Role <span class="text-danger">*</span></label>
                            <div class="row g-2" id="roleSelector">
                                @foreach($fixedRole ? [] : $roleOptions as $r)
                                    <div class="col-6 col-md-3">
                                        <input type="radio" class="btn-check" name="role"
                                               id="role_{{ $r['value'] }}" value="{{ $r['value'] }}"
                                               {{ old('role', request('role')) === $r['value'] ? 'checked' : '' }}>
                                        <label class="btn btn-outline-{{ $r['color'] }} w-100 d-flex flex-column align-items-center py-3 gap-1"
                                               for="role_{{ $r['value'] }}">
                                            <i class="bi {{ $r['icon'] }} fs-4"></i>
                                            <span class="small fw-medium">{{ $r['label'] }}</span>
                                        </label>
                                    </div>
                                @endforeach
                            </div>
                            @error('role')
                                <div class="text-danger small mt-1">{{ $message }}</div>
                            @enderror
                        </div>

                        {{-- Name --}}
                        <div class="mb-3">
                            <label class="form-label fw-medium">Full Name <span class="text-danger">*</span></label>
                            <input type="text" name="name"
                                   class="form-control @error('name') is-invalid @enderror"
                                   value="{{ old('name') }}" placeholder="Enter full name" required>
                            @error('name')<div class="invalid-feedback">{{ $message }}</div>@enderror
                        </div>

                        {{-- Login ID --}}
                        <div class="mb-3">
                            <label class="form-label fw-medium">Login ID</label>
                            <input type="text" name="username" maxlength="30" autocapitalize="characters"
                                   class="form-control @error('username') is-invalid @enderror"
                                   value="{{ old('username') }}" placeholder="Leave blank to auto-generate">
                            @error('username')<div class="invalid-feedback">{{ $message }}</div>@enderror
                            <div class="form-text">Students and parents can log in with this, their email or mobile. Blank = created for you (e.g. {{ $institute->receiptPrefix() }}-1001).</div>
                        </div>

                        {{-- Email --}}
                        <div class="mb-3">
                            <label class="form-label fw-medium">Email Address</label>
                            <input type="email" name="email"
                                   class="form-control @error('email') is-invalid @enderror"
                                   value="{{ old('email') }}" placeholder="Optional - user@example.com">
                            @error('email')<div class="invalid-feedback">{{ $message }}</div>@enderror
                        </div>

                        {{-- Phone --}}
                        <div class="mb-3">
                            <label class="form-label fw-medium">Mobile Number</label>
                            <input type="tel" name="phone" inputmode="tel" maxlength="20"
                                   class="form-control @error('phone') is-invalid @enderror"
                                   value="{{ old('phone') }}" placeholder="10-digit mobile, e.g. 98765 43210">
                            @error('phone')<div class="invalid-feedback">{{ $message }}</div>@enderror
                            <div class="form-text">Strongly recommended for parents - used for SMS/WhatsApp alerts.</div>
                        </div>

                        {{-- Password --}}
                        <div class="mb-3">
                            <label class="form-label fw-medium">Password <span class="text-danger">*</span></label>
                            <input type="password" name="password"
                                   class="form-control @error('password') is-invalid @enderror"
                                   placeholder="Min 8 characters" required>
                            @error('password')<div class="invalid-feedback">{{ $message }}</div>@enderror
                            <div class="form-text">A starting password - they will be asked to set their own on first login.</div>
                        </div>

                        <div class="mb-4">
                            <label class="form-label fw-medium">Confirm Password <span class="text-danger">*</span></label>
                            <input type="password" name="password_confirmation"
                                   class="form-control" placeholder="Repeat password" required>
                        </div>

                        {{-- Student-only fields: class, section, guardian --}}
                        <div id="studentOnlyFields" style="display:none!important">
                            <div class="mb-4 p-3 rounded-3 border bg-light">
                                <div class="fw-semibold small mb-3 text-muted text-uppercase" style="letter-spacing:.06em;">
                                    <i class="bi bi-collection me-1"></i> Assign Class & Section
                                </div>
                                @if($classes->isEmpty())
                                    <div class="alert alert-warning py-2 px-3 small mb-0 d-flex align-items-center justify-content-between flex-wrap gap-2">
                                        <span><i class="bi bi-exclamation-triangle me-1"></i>No classes created yet — this student will be added without a class.</span>
                                        <a href="{{ route('admin.classes.index') }}" class="btn btn-sm btn-outline-dark">Create a Class</a>
                                    </div>
                                @else
                                <div class="row g-3">
                                    <div class="col-md-6">
                                        <label class="form-label fw-medium small">Class</label>
                                        <select name="edu_class_id" id="classSelect"
                                                class="form-select @error('edu_class_id') is-invalid @enderror">
                                            <option value="">— Select Class —</option>
                                            @foreach($classes as $cls)
                                                <option value="{{ $cls->id }}"
                                                        {{ old('edu_class_id') == $cls->id ? 'selected' : '' }}>
                                                    {{ $cls->name }}
                                                </option>
                                            @endforeach
                                        </select>
                                        @error('edu_class_id')<div class="invalid-feedback">{{ $message }}</div>@enderror
                                    </div>
                                    <div class="col-md-6">
                                        <label class="form-label fw-medium small">Section</label>
                                        <select name="section_id" id="sectionSelect" data-selected="{{ old('section_id') }}"
                                                class="form-select @error('section_id') is-invalid @enderror">
                                            <option value="">— Select Section —</option>
                                        </select>
                                        @error('section_id')<div class="invalid-feedback">{{ $message }}</div>@enderror
                                    </div>
                                </div>
                                @endif
                            </div>

                            @if($guardians->isNotEmpty())
                            <div class="mb-4 p-3 rounded-3 border bg-light">
                                <div class="fw-semibold small mb-3 text-muted text-uppercase" style="letter-spacing:.06em;">
                                    <i class="bi bi-people me-1"></i> Link Parent / Guardian (Optional)
                                </div>
                                <select name="guardian_id" class="form-select @error('guardian_id') is-invalid @enderror">
                                    <option value="">— No Guardian —</option>
                                    @foreach($guardians as $g)
                                        <option value="{{ $g->id }}" {{ old('guardian_id') == $g->id ? 'selected' : '' }}>
                                            {{ $g->name }} &mdash; {{ $g->phone ? \App\Support\Phone::format($g->phone) : ($g->email ?: $g->username) }}
                                        </option>
                                    @endforeach
                                </select>
                                @error('guardian_id')<div class="invalid-feedback">{{ $message }}</div>@enderror
                            </div>
                            @endif
                        </div>

                        <div class="d-flex gap-2">
                            <button type="submit" class="btn btn-primary">
                                <i class="bi bi-person-plus me-1"></i> Add User
                            </button>
                            <a href="{{ route('admin.users.index') }}" class="btn btn-outline-secondary">
                                Cancel
                            </a>
                        </div>

                    </form>
                </div>
            </div>
        </div>
    </div>

@endsection

@push('scripts')
<script>
(function () {
    // sections data: { classId: [{id, name}, ...] } — empty object if no classes exist yet
    const sectionsData = @json($classes->mapWithKeys(fn($c) => [$c->id => $c->sections->map(fn($s) => ['id'=>$s->id,'name'=>$s->name])]));

    const radios        = document.querySelectorAll('input[name="role"]');
    const studentFields = document.getElementById('studentOnlyFields');
    const classSelect   = document.getElementById('classSelect');
    const secSelect     = document.getElementById('sectionSelect');

    function toggleFields() {
        const role = document.querySelector('input[name="role"]:checked')?.value;
        if (role === 'student') {
            studentFields.style.removeProperty('display');
        } else {
            studentFields.style.setProperty('display', 'none', 'important');
        }
    }

    function populateSections() {
        if (!classSelect || !secSelect) return;
        const classId = classSelect.value;
        secSelect.innerHTML = '<option value="">— Select Section —</option>';
        if (classId && sectionsData[classId]) {
            sectionsData[classId].forEach(s => {
                const opt = document.createElement('option');
                opt.value = s.id;
                opt.textContent = s.name;
                // keep the section chosen before a validation error
                if (String(s.id) === String(secSelect.dataset.selected)) opt.selected = true;
                secSelect.appendChild(opt);
            });
        }
        secSelect.dataset.selected = '';
    }

    radios.forEach(r => r.addEventListener('change', toggleFields));
    if (classSelect) classSelect.addEventListener('change', populateSections);

    // Run on load (in case role is pre-selected via URL param)
    toggleFields();
    populateSections();
})();
</script>
@endpush
