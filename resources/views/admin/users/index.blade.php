@extends('layouts.app')

@php
    // Sidebar "Teachers", "Students"... open this page on one role.
    $roleMeta = [
        'teacher'  => ['one' => 'Teacher',  'many' => 'Teachers',  'icon' => 'bi-person-workspace', 'tone' => 'green',  'stat' => 'total_teachers',  'hint' => 'Teachers take attendance, enter marks and post notices.'],
        'student'  => ['one' => 'Student',  'many' => 'Students',  'icon' => 'bi-mortarboard',      'tone' => 'blue',   'stat' => 'total_students',  'hint' => 'Students see their attendance, results, fees and study material.'],
        'employee' => ['one' => 'Employee', 'many' => 'Employees', 'icon' => 'bi-briefcase',        'tone' => 'amber',  'stat' => 'total_employees', 'hint' => 'Office and support staff - accounts, reception, transport.'],
        'parent'   => ['one' => 'Parent',   'many' => 'Parents',   'icon' => 'bi-people',           'tone' => 'violet', 'stat' => 'total_guardians', 'hint' => 'Parents follow their child\'s attendance, fees and results.'],
    ];
    $current   = $role ? $roleMeta[$role->value] : null;
    $title     = $current['many'] ?? 'All members';
    $addLabel  = 'Add '.strtolower($current['one'] ?? 'member');
    $detailsHead = match ($role?->value) {
        'student' => 'Class', 'teacher' => 'Subject', 'employee' => 'Designation', 'parent' => 'Children', default => 'Details',
    };
    // Re-open the drawer after a failed save, or when linked with ?add=1.
    $openPanel = old('_panel') || request()->boolean('add');
@endphp

@section('title', $title)
@section('page_title', $title)

@section('content')

    <div class="people-head">
        <div class="d-flex align-items-center gap-3">
            <div class="people-head-icon tone-{{ $current['tone'] ?? 'indigo' }}">
                <i class="bi {{ $current['icon'] ?? 'bi-people' }}"></i>
            </div>
            <div>
                <h1 class="dash-title mb-0">{{ $title }}</h1>
                <p class="dash-subtitle mb-0">{{ $current['hint'] ?? 'Everyone at '.$institute->name.' - teachers, students, staff and parents.' }}</p>
            </div>
        </div>
        <div class="people-head-actions">
            <button type="button" class="btn btn-light border" data-bs-toggle="modal" data-bs-target="#importModal">
                <i class="bi bi-cloud-upload me-1"></i>Import
            </button>
            <a href="{{ route('admin.users.export', array_filter(['role' => $role?->value])) }}" class="btn btn-light border">
                <i class="bi bi-download me-1"></i>Export
            </a>
            <button type="button" class="btn btn-primary people-add-btn" data-bs-toggle="offcanvas" data-bs-target="#addUserPanel">
                <i class="bi bi-plus-lg me-1"></i>{{ $addLabel }}
            </button>
        </div>
    </div>

    @if(session('success'))
        <div class="alert alert-success alert-dismissible fade show border-0 rounded-3 mb-3" role="alert">
            <i class="bi bi-check-circle-fill me-2"></i>{{ session('success') }}
            <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
        </div>
    @endif

    <div class="card border-0 shadow-sm rounded-4">
        <form method="GET" action="{{ route('admin.users.index') }}" class="list-toolbar">
            @if($role)<input type="hidden" name="role" value="{{ $role->value }}">@endif
            <div class="list-search">
                <i class="bi bi-search"></i>
                <input type="search" name="search" value="{{ request('search') }}" class="form-control"
                       placeholder="Search {{ strtolower($title) }} by name, Login ID, email or mobile">
            </div>
            {{-- Columns picker + Print (public/assets/js/table-tools.js) --}}
            <div data-table-tools="usersTable" class="ms-auto"></div>
        </form>

        <div class="table-responsive">
            <table class="table-modern list-table w-100" id="usersTable" data-print-title="{{ $title }} - {{ $institute->name }}">
                <thead>
                    <tr>
                        <th class="ps-4" data-no-toggle>Name</th>
                        <th>Contact</th>
                        @unless($role)<th>Role</th>@endunless
                        <th>{{ $detailsHead }}</th>
                        <th>Status</th>
                        <th>Joined</th>
                        <th class="text-end pe-4" data-no-toggle data-no-print></th>
                    </tr>
                </thead>
                <tbody>
                    @forelse($users as $user)
                        <tr>
                            <td class="ps-4">
                                <div class="d-flex align-items-center gap-3">
                                    <div class="people-avatar tone-{{ $roleMeta[$user->role->value]['tone'] ?? 'indigo' }}">
                                        {{ collect(preg_split('/\s+/', trim($user->name)))->take(2)->map(fn ($w) => mb_strtoupper(mb_substr($w, 0, 1)))->implode('') }}
                                    </div>
                                    <div>
                                        <a href="{{ route('admin.users.edit', $user) }}" class="list-name">{{ $user->name }}</a>
                                        <div class="list-sub">{{ $user->username }}</div>
                                    </div>
                                </div>
                            </td>
                            <td class="nowrap">
                                @if($user->phone)
                                    <div>{{ \App\Support\Phone::format($user->phone) }}</div>
                                @endif
                                <div class="list-sub">{{ $user->email ?: ($user->phone ? '' : '—') }}</div>
                            </td>
                            @unless($role)
                                <td><span class="people-role tone-{{ $roleMeta[$user->role->value]['tone'] ?? 'indigo' }}">{{ $user->roleLabel() }}</span></td>
                            @endunless
                            <td>
                                @switch($user->role->value)
                                    @case('student')
                                        @if($user->eduClass)
                                            <div class="nowrap fw-medium">
                                                {{ \App\Support\ClassTemplates::label($user->eduClass->name) }}@if($user->section) · {{ $user->section->name }}@endif
                                                @if($user->roll_no)<span class="text-muted fw-normal"> · Roll {{ $user->roll_no }}</span>@endif
                                            </div>
                                        @else
                                            <div class="text-warning small fw-semibold nowrap"><i class="bi bi-exclamation-circle me-1"></i>No class</div>
                                        @endif
                                        <div class="list-sub">
                                            @if($user->admission_no)Adm {{ $user->admission_no }}@endif
                                            @if($user->father_name){{ $user->admission_no ? ' · ' : '' }}{{ ['male' => 'S/o', 'female' => 'D/o'][$user->gender] ?? 'Father:' }} {{ $user->father_name }}@endif
                                        </div>
                                        @break
                                    @case('teacher')
                                        <div class="nowrap fw-medium">{{ $user->subject ?: '—' }}</div>
                                        @if($classTeacherOf->has($user->id))
                                            <div class="list-sub">Class teacher · {{ $classTeacherOf[$user->id] }}</div>
                                        @endif
                                        @break
                                    @case('employee')
                                        <div class="nowrap fw-medium">{{ $user->designation ?: '—' }}</div>
                                        @break
                                    @case('parent')
                                        @if($user->children->isNotEmpty())
                                            <div class="small">Parent of
                                                @foreach($user->children as $child)
                                                    <a href="{{ route('admin.users.edit', $child) }}" class="fw-medium">{{ $child->name }}</a>{{ $loop->last ? '' : ', ' }}
                                                @endforeach
                                            </div>
                                        @else
                                            <div class="text-warning small fw-semibold nowrap"><i class="bi bi-exclamation-circle me-1"></i>No child linked</div>
                                        @endif
                                        @break
                                @endswitch
                            </td>
                            <td>
                                @if(($user->status?->value ?? 'active') === 'active')
                                    <span class="status-pill status-pill-active">Active</span>
                                @else
                                    <span class="status-pill status-pill-blocked">{{ $user->status->label() }}</span>
                                @endif
                            </td>
                            <td class="nowrap text-muted">{{ $user->created_at->format('j M Y') }}</td>
                            <td class="text-end pe-4">
                                <div class="dropdown">
                                    <button type="button" class="kebab-btn" data-bs-toggle="dropdown" aria-expanded="false"
                                            data-bs-popper-config='{"strategy":"fixed"}' aria-label="Actions for {{ $user->name }}">
                                        <i class="bi bi-three-dots"></i>
                                    </button>
                                    <ul class="dropdown-menu dropdown-menu-end row-menu">
                                        <li>
                                            <a class="dropdown-item" href="{{ route('admin.users.edit', $user) }}">
                                                <i class="bi bi-pencil"></i>Edit
                                            </a>
                                        </li>
                                        <li>
                                            <a class="dropdown-item" href="{{ route('admin.users.edit', $user) }}#password">
                                                <i class="bi bi-key"></i>Reset password
                                            </a>
                                        </li>
                                        @if($user->role === \App\Enums\Role::Student)
                                        @module('id_cards')
                                        <li>
                                            <a class="dropdown-item" href="{{ route('admin.certificates.show', [$user, 'type' => 'bonafide']) }}" target="_blank">
                                                <i class="bi bi-award"></i>Certificates
                                            </a>
                                        </li>
                                        @endmodule
                                        @endif
                                        <li><hr class="dropdown-divider"></li>
                                        <li>
                                            <form method="POST" action="{{ route('admin.users.destroy', $user) }}"
                                                  onsubmit="return confirm('Remove {{ addslashes($user->name) }}?')">
                                                @csrf @method('DELETE')
                                                <button type="submit" class="dropdown-item text-danger"><i class="bi bi-trash"></i>Remove</button>
                                            </form>
                                        </li>
                                    </ul>
                                </div>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="7">
                                <div class="people-empty">
                                    <div class="people-head-icon tone-{{ $current['tone'] ?? 'indigo' }} mx-auto mb-3">
                                        <i class="bi {{ $current['icon'] ?? 'bi-people' }}"></i>
                                    </div>
                                    @if(request('search'))
                                        <div class="fw-semibold mb-1">No {{ strtolower($title) }} match "{{ request('search') }}"</div>
                                        <a href="{{ route('admin.users.index', array_filter(['role' => $role?->value])) }}">Clear search</a>
                                    @else
                                        <div class="fw-semibold mb-1">No {{ strtolower($title) }} yet</div>
                                        <p class="text-muted small mb-3">Add one now, or import many at once from a CSV file.</p>
                                        <button type="button" class="btn btn-primary btn-sm" data-bs-toggle="offcanvas" data-bs-target="#addUserPanel">
                                            <i class="bi bi-plus-lg me-1"></i>{{ $addLabel }}
                                        </button>
                                    @endif
                                </div>
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        @if($users->total() > 0)
            <div class="list-footer">
                <span class="text-muted small">{{ $users->firstItem() }}–{{ $users->lastItem() }} of {{ $users->total() }}</span>
                @if($users->hasPages())
                    {{ $users->links('pagination::bootstrap-5') }}
                @endif
            </div>
        @endif
    </div>

    {{-- ── Drawer: Add member ─────────────────────────────────── --}}
    <div class="offcanvas offcanvas-end people-drawer" tabindex="-1" id="addUserPanel" aria-labelledby="addUserTitle">
        <form action="{{ route('admin.users.store') }}" method="POST" class="d-flex flex-column h-100" id="addUserForm" autocomplete="off">
            @csrf
            <input type="hidden" name="_panel" value="1">
            <input type="hidden" name="list_role" value="{{ $role?->value }}">
            <input type="hidden" name="enquiry_id" value="{{ old('enquiry_id', request('enquiry')) }}">

            <div class="people-drawer-head">
                <div class="people-head-icon tone-{{ $current['tone'] ?? 'indigo' }}" id="drawerIcon">
                    <i class="bi {{ $current['icon'] ?? 'bi-person-plus' }}"></i>
                </div>
                <div class="flex-grow-1">
                    <h5 class="mb-0 fw-bold" id="addUserTitle">Add new {{ strtolower($current['one'] ?? 'member') }}</h5>
                    <div class="text-muted small">A Login ID is created automatically.</div>
                </div>
                <button type="button" class="btn-close" data-bs-dismiss="offcanvas" aria-label="Close"></button>
            </div>

            <div class="people-drawer-body">
                @if($errors->any())
                    <div class="alert alert-danger py-2 small">
                        <ul class="mb-0 ps-3">
                            @foreach($errors->all() as $error)<li>{{ $error }}</li>@endforeach
                        </ul>
                    </div>
                @endif

                @if($role)
                    <input type="hidden" name="role" value="{{ $role->value }}" id="roleInput">
                @else
                    <label class="form-label fw-medium">Role <span class="text-danger">*</span></label>
                    <div class="people-role-picker mb-3">
                        @foreach($roleMeta as $value => $meta)
                            <input type="radio" class="btn-check" name="role" id="pick_{{ $value }}" value="{{ $value }}"
                                   @checked(old('role', request('enquiry') ? 'student' : 'teacher') === $value)>
                            <label for="pick_{{ $value }}" class="people-role-option tone-{{ $meta['tone'] }}">
                                <i class="bi {{ $meta['icon'] }}"></i>{{ $meta['one'] }}
                            </label>
                        @endforeach
                    </div>
                @endif

                @php
                    $err = fn ($f) => $errors->has($f) ? 'is-invalid' : '';
                @endphp

                {{-- Student without any class to put them in --}}
                @if($classes->isEmpty())
                    <div class="people-notice mb-3" data-roles="student">
                        <i class="bi bi-exclamation-triangle"></i>
                        <div>
                            <div class="fw-semibold">Create a class first</div>
                            <div class="small">Every student belongs to a class. Add your classes and sections, then come back to admit students.</div>
                            <a href="{{ route('admin.classes.index') }}" class="btn btn-sm btn-primary mt-2"><i class="bi bi-plus-lg me-1"></i>Create classes</a>
                        </div>
                    </div>
                @endif

                <div class="people-group">
                    <div class="people-group-title" data-roles="student">Student</div>
                    <div class="mb-3">
                        <label class="form-label fw-medium" for="fName">Full name <span class="text-danger">*</span></label>
                        <input type="text" name="name" id="fName" class="form-control {{ $err('name') }}"
                               value="{{ old('name', request('name')) }}" placeholder="e.g. Priya Sharma" required autocomplete="off">
                    </div>

                    @if($classes->isNotEmpty())
                        <div class="row g-3 mb-3" data-roles="student">
                            <div class="col-7">
                                <label class="form-label fw-medium" for="fClass">Class <span class="text-danger">*</span></label>
                                <select name="edu_class_id" id="fClass" class="form-select {{ $err('edu_class_id') }}" required>
                                    <option value="">Select class</option>
                                    @foreach($classes as $cls)
                                        <option value="{{ $cls->id }}" @selected(old('edu_class_id') == $cls->id)
                                                data-sections='@json($cls->sections->map(fn ($s) => ['id' => $s->id, 'name' => $s->name]))'>
                                            {{ $cls->name }}
                                        </option>
                                    @endforeach
                                </select>
                            </div>
                            <div class="col-5">
                                <label class="form-label fw-medium" for="fSection">Section</label>
                                <select name="section_id" id="fSection" data-selected="{{ old('section_id') }}" class="form-select {{ $err('section_id') }}">
                                    <option value="">—</option>
                                </select>
                            </div>
                        </div>
                    @endif

                    <div class="row g-3 mb-3" data-roles="student">
                        <div class="col-6">
                            <label class="form-label fw-medium" for="fAdm">Admission no.</label>
                            <input type="text" name="admission_no" id="fAdm" maxlength="30" class="form-control {{ $err('admission_no') }}"
                                   value="{{ old('admission_no') }}" placeholder="Auto">
                        </div>
                        <div class="col-6">
                            <label class="form-label fw-medium" for="fRoll">Roll no.</label>
                            <input type="text" name="roll_no" id="fRoll" maxlength="10" class="form-control {{ $err('roll_no') }}" value="{{ old('roll_no') }}">
                        </div>
                    </div>

                    <div class="mb-3" data-roles="teacher">
                        <label class="form-label fw-medium" for="fSubject">Subject</label>
                        <input type="text" name="subject" id="fSubject" list="subjectList" maxlength="100" class="form-control {{ $err('subject') }}"
                               value="{{ old('subject') }}" placeholder="e.g. Mathematics">
                        <datalist id="subjectList">
                            @foreach(\App\Http\Requests\Admin\StoreUserRequest::SUBJECTS as $sub)<option value="{{ $sub }}">@endforeach
                        </datalist>
                    </div>

                    <div class="mb-3" data-roles="employee">
                        <label class="form-label fw-medium" for="fDesignation">Designation <span class="text-danger">*</span></label>
                        <input type="text" name="designation" id="fDesignation" list="designationList" maxlength="60" class="form-control {{ $err('designation') }}"
                               value="{{ old('designation') }}" placeholder="e.g. Accountant, Driver" required>
                        <datalist id="designationList">
                            @foreach(\App\Http\Requests\Admin\StoreUserRequest::DESIGNATIONS as $d)<option value="{{ $d }}">@endforeach
                        </datalist>
                    </div>

                    <div class="row g-3 mb-3" data-roles="student teacher employee">
                        <div class="col-6" data-roles="student">
                            <label class="form-label fw-medium" for="fDob">Date of birth</label>
                            <input type="date" name="date_of_birth" id="fDob" class="form-control {{ $err('date_of_birth') }}" value="{{ old('date_of_birth') }}">
                        </div>
                        <div class="col-6">
                            <label class="form-label fw-medium d-block">Gender</label>
                            <div class="people-seg">
                                @foreach(['male' => 'Male', 'female' => 'Female'] as $g => $gl)
                                    <input type="radio" class="btn-check" name="gender" id="g_{{ $g }}" value="{{ $g }}" @checked(old('gender') === $g)>
                                    <label for="g_{{ $g }}">{{ $gl }}</label>
                                @endforeach
                            </div>
                        </div>
                    </div>
                </div>

                {{-- Parents: their account is found or created from the mobile --}}
                <div class="people-group" data-roles="student">
                    <div class="people-group-title">Parents</div>
                    <div class="row g-3 mb-3">
                        <div class="col-6">
                            <label class="form-label fw-medium" for="fFather">Father's name</label>
                            <input type="text" name="father_name" id="fFather" class="form-control {{ $err('father_name') }}" value="{{ old('father_name', request('father_name')) }}">
                        </div>
                        <div class="col-6">
                            <label class="form-label fw-medium" for="fMother">Mother's name</label>
                            <input type="text" name="mother_name" id="fMother" class="form-control {{ $err('mother_name') }}" value="{{ old('mother_name') }}">
                        </div>
                    </div>
                    <div class="mb-1">
                        <label class="form-label fw-medium" for="fParentPhone">Parent's mobile</label>
                        <input type="tel" name="parent_phone" id="fParentPhone" inputmode="tel" maxlength="20" class="form-control {{ $err('parent_phone') }}"
                               value="{{ old('parent_phone', request('parent_phone')) }}" placeholder="98765 43210">
                        <div class="form-text"><i class="bi bi-magic me-1"></i>Creates the parent's login automatically. A brother or sister already here? Use the same mobile and they're linked to the same parent.</div>
                    </div>
                    <div class="mt-3">
                        <label class="form-label fw-medium" for="fAddress">Address</label>
                        <textarea name="address" id="fAddress" rows="2" maxlength="500" class="form-control {{ $err('address') }}">{{ old('address') }}</textarea>
                    </div>
                </div>

                <div class="people-group">
                    <div class="people-group-title" data-roles="student">Student login</div>
                    <div class="row g-3 mb-3">
                        <div class="col-sm-6">
                            <label class="form-label fw-medium" for="fPhone"><span data-roles="student">Student's mobile</span><span data-roles="teacher employee parent">Mobile</span></label>
                            <input type="tel" name="phone" id="fPhone" inputmode="tel" maxlength="20"
                                   class="form-control {{ $err('phone') }}" value="{{ old('phone') }}" placeholder="Optional">
                        </div>
                        <div class="col-sm-6">
                            <label class="form-label fw-medium" for="fEmail">Email</label>
                            <input type="email" name="email" id="fEmail" class="form-control {{ $err('email') }}"
                                   value="{{ old('email') }}" placeholder="Optional">
                        </div>
                    </div>

                    <div class="mb-3">
                        <label class="form-label fw-medium" for="fPassword">Starting password <span class="text-danger">*</span></label>
                        <div class="input-group">
                            <input type="text" name="password" id="fPassword" minlength="8" required autocomplete="off"
                                   class="form-control font-monospace {{ $err('password') }}" placeholder="Min 8 characters">
                            <button type="button" class="btn btn-light border" id="genPassword" title="Generate a password">
                                <i class="bi bi-magic me-1"></i>Generate
                            </button>
                        </div>
                        <div class="form-text">Share it with them - they set their own on first login.</div>
                    </div>

                    <div data-roles="parent" class="mb-3">
                        <label class="form-label fw-medium" for="fAddress2">Address</label>
                        <textarea name="address" id="fAddress2" rows="2" maxlength="500" class="form-control">{{ old('address') }}</textarea>
                    </div>

                    <details class="people-more" @if(old('username')) open @endif>
                        <summary>Custom Login ID</summary>
                        <input type="text" name="username" maxlength="30" autocapitalize="characters"
                               class="form-control mt-2 {{ $err('username') }}"
                               value="{{ old('username') }}" placeholder="Blank = {{ $institute->receiptPrefix() }}-1001, {{ $institute->receiptPrefix() }}-1002...">
                    </details>
                </div>
            </div>

            <div class="people-drawer-foot">
                <button type="button" class="btn btn-light border" data-bs-dismiss="offcanvas">Cancel</button>
                <button type="submit" class="btn btn-primary flex-grow-1" id="drawerSubmit">
                    <i class="bi bi-check-lg me-1"></i><span>{{ $role ? $addLabel : 'Add member' }}</span>
                </button>
            </div>
        </form>
    </div>

    {{-- ── Modal: Import CSV ──────────────────────────────────── --}}
    <div class="modal fade" id="importModal" tabindex="-1" aria-labelledby="importTitle">
        <div class="modal-dialog modal-dialog-centered">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title" id="importTitle"><i class="bi bi-cloud-upload text-primary me-2"></i>Import from CSV</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                </div>
                <form action="{{ route('admin.users.import') }}" method="POST" enctype="multipart/form-data">
                    @csrf
                    <div class="modal-body">
                        <p class="small text-muted">
                            Columns: <strong>Name, Email, Role, Password, Phone</strong>. Role is teacher, student, employee or parent;
                            email and phone are optional - everyone gets a Login ID.
                        </p>
                        <label class="people-drop" for="importFile">
                            <i class="bi bi-file-earmark-spreadsheet"></i>
                            <span class="fw-semibold" id="importFileName">Choose a CSV file</span>
                            <span class="text-muted small">Up to 2 MB</span>
                            <input type="file" name="file" id="importFile" class="d-none" accept=".csv,.txt" required
                                   onchange="document.getElementById('importFileName').textContent = this.files[0]?.name || 'Choose a CSV file'">
                        </label>
                    </div>
                    <div class="modal-footer">
                        <button type="button" class="btn btn-light border me-auto" onclick="downloadTemplate()">
                            <i class="bi bi-download me-1"></i>Template
                        </button>
                        <button type="submit" class="btn btn-primary"><i class="bi bi-cloud-upload me-1"></i>Import</button>
                    </div>
                </form>
            </div>
        </div>
    </div>

@endsection

@push('scripts')
<script>
(function () {
    const meta = @json(collect($roleMeta)->map(fn ($m) => ['one' => $m['one'], 'icon' => $m['icon'], 'tone' => $m['tone']]));
    const panel = document.getElementById('addUserPanel');
    const hasClasses = {{ $classes->isNotEmpty() ? 'true' : 'false' }};

    // Role picker (All tab): title, icon, button and class fields follow it.
    function currentRole() {
        return document.querySelector('input[name="role"]:checked')?.value
            || document.getElementById('roleInput')?.value || '';
    }
    function syncRole() {
        const role = currentRole(), m = meta[role];
        // Show only this role's fields; hidden ones are disabled so they
        // are neither required nor sent.
        panel.querySelectorAll('[data-roles]').forEach(el => {
            const on = el.dataset.roles.split(' ').includes(role);
            el.classList.toggle('d-none', !on);
            el.querySelectorAll('input, select, textarea').forEach(i => { if (i.name !== 'role') i.disabled = !on; });
        });
        document.getElementById('drawerSubmit').disabled = role === 'student' && !hasClasses;
        if (!m || document.getElementById('roleInput')) return;
        document.getElementById('addUserTitle').textContent = 'Add new ' + m.one.toLowerCase();
        document.querySelector('#drawerSubmit span').textContent = 'Add ' + m.one.toLowerCase();
        const icon = document.getElementById('drawerIcon');
        icon.className = 'people-head-icon tone-' + m.tone;
        icon.innerHTML = '<i class="bi ' + m.icon + '"></i>';
    }
    document.querySelectorAll('input[name="role"]').forEach(r => r.addEventListener('change', syncRole));
    syncRole();

    // Class -> its sections
    const cls = document.getElementById('fClass'), sec = document.getElementById('fSection');
    function fillSections() {
        if (!cls || !sec) return;
        const list = JSON.parse(cls.selectedOptions[0]?.dataset.sections || '[]');
        sec.innerHTML = '<option value="">Select section</option>';
        list.forEach(s => {
            const o = new Option(s.name, s.id);
            if (String(s.id) === String(sec.dataset.selected)) o.selected = true;
            sec.appendChild(o);
        });
        sec.dataset.selected = '';
    }
    cls?.addEventListener('change', fillSections);
    fillSections();

    // Easy-to-read password, e.g. "Rose-4827"
    document.getElementById('genPassword').addEventListener('click', function () {
        const words = ['Rose', 'Lotus', 'Tiger', 'River', 'Cloud', 'Mango', 'Eagle', 'Pearl', 'Maple', 'Star'];
        const pick = words[Math.floor(Math.random() * words.length)];
        document.getElementById('fPassword').value = pick + '@' + (1000 + Math.floor(Math.random() * 9000));
    });

    panel.addEventListener('shown.bs.offcanvas', () => document.getElementById('fName').focus());
    @if($openPanel)
        bootstrap.Offcanvas.getOrCreateInstance(panel).show();
    @endif
})();

function downloadTemplate() {
    const rows = [
        ['Name', 'Email', 'Role', 'Password', 'Phone'],
        ['Rahul Sharma', 'rahul@school.in', 'student', 'pass@123', ''],
        ['Priya Gupta', 'priya@school.in', 'teacher', 'pass@123', '9876543210'],
        ['Suresh Sharma', 'suresh@gmail.com', 'parent', 'pass@123', '9123456780'],
    ];
    const csv = rows.map(r => r.map(v => `"${v}"`).join(',')).join('\n');
    const a = document.createElement('a');
    a.href = URL.createObjectURL(new Blob([csv], { type: 'text/csv' }));
    a.download = 'users_import_template.csv';
    a.click();
}
</script>
@endpush
