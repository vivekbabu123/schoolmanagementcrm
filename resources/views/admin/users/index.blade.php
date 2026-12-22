@extends('layouts.app')
@section('title', 'Manage Users')
@section('page_title', 'Manage Users')

@section('content')

{{-- Page Header --}}
<div class="page-header-strip">
    <div>
        <h1 class="page-header-title">Members</h1>
        <p class="page-header-sub">{{ $institute->name }} &mdash; all teachers, students, employees & parents</p>
    </div>
</div>

{{-- Flash --}}
@if(session('success'))
    <div class="mod-alert mod-alert-success mb-3">
        <i class="bi bi-check-circle-fill me-2"></i>{{ session('success') }}
    </div>
@endif

{{-- Stat Strip --}}
<div class="stat-strip mb-4">
    <div class="stat-chip">
        <div class="stat-chip-icon" style="background:#dbeafe;color:#1d4ed8;"><i class="bi bi-person-workspace"></i></div>
        <div><div class="stat-chip-val">{{ $stats['total_teachers'] }}</div><div class="stat-chip-lbl">Teachers</div></div>
    </div>
    <div class="stat-chip">
        <div class="stat-chip-icon" style="background:#dcfce7;color:#15803d;"><i class="bi bi-mortarboard"></i></div>
        <div><div class="stat-chip-val">{{ $stats['total_students'] }}</div><div class="stat-chip-lbl">Students</div></div>
    </div>
    <div class="stat-chip">
        <div class="stat-chip-icon" style="background:#fef3c7;color:#b45309;"><i class="bi bi-briefcase"></i></div>
        <div><div class="stat-chip-val">{{ $stats['total_employees'] }}</div><div class="stat-chip-lbl">Employees</div></div>
    </div>
    <div class="stat-chip">
        <div class="stat-chip-icon" style="background:#ede9fe;color:#6d28d9;"><i class="bi bi-people-fill"></i></div>
        <div><div class="stat-chip-val">{{ $stats['total_guardians'] }}</div><div class="stat-chip-lbl">Parents</div></div>
    </div>
</div>

{{-- Table Panel --}}
<div class="tbl-panel">

    {{-- Toolbar --}}
    <form method="GET" action="{{ route('admin.users.index') }}" id="filterForm">
    <div class="tbl-toolbar">

        {{-- Search --}}
        <div class="tbl-search-wrap">
            <i class="bi bi-search"></i>
            <input type="text" name="search" class="tbl-search"
                   placeholder="Search name, Login ID, email or mobile…"
                   value="{{ request('search') }}"
                   onchange="document.getElementById('filterForm').submit()">
        </div>

        {{-- Role Filter --}}
        <select name="role" class="tbl-filter-select" onchange="document.getElementById('filterForm').submit()">
            <option value="">All Roles</option>
            <option value="teacher"  {{ request('role') === 'teacher'  ? 'selected' : '' }}>Teachers</option>
            <option value="student"  {{ request('role') === 'student'  ? 'selected' : '' }}>Students</option>
            <option value="employee" {{ request('role') === 'employee' ? 'selected' : '' }}>Employees</option>
            <option value="parent"   {{ request('role') === 'parent'   ? 'selected' : '' }}>Parents</option>
        </select>

        <div class="ms-auto d-flex gap-2 flex-wrap">
            {{-- Columns picker + Print (public/assets/js/table-tools.js) --}}
            <div data-table-tools="usersTable"></div>

            {{-- Export --}}
            <a href="{{ route('admin.users.export', request()->only('role')) }}" class="btn-export">
                <i class="bi bi-file-earmark-spreadsheet"></i> Export CSV
            </a>

            {{-- Import --}}
            <button type="button" class="btn-import" data-bs-toggle="modal" data-bs-target="#importModal">
                <i class="bi bi-cloud-upload"></i> Import CSV
            </button>

            {{-- Add User --}}
            <button type="button" class="btn-add-new" data-bs-toggle="offcanvas" data-bs-target="#addUserPanel">
                <i class="bi bi-plus-lg"></i> Add User
            </button>
        </div>
    </div>
    </form>

    {{-- Table --}}
    <div class="table-responsive">
        <table class="tbl-compact" id="usersTable" data-print-title="Members{{ request('role') ? ' — '.ucfirst(request('role')).'s' : '' }}">
            <thead>
                <tr>
                    <th style="width:40px" data-no-toggle>#</th>
                    <th>Name</th>
                    <th>Contact</th>
                    <th>Role</th>
                    <th>Class / Section</th>
                    <th>Status</th>
                    <th>Joined</th>
                    <th style="width:90px" data-no-toggle data-no-print aria-label="Actions"></th>
                </tr>
            </thead>
            <tbody>
                @forelse($users as $user)
                <tr>
                    <td class="text-muted">{{ $users->firstItem() + $loop->index }}</td>
                    <td>
                        <div class="d-flex align-items-center gap-2">
                            <div class="tbl-avatar bg-{{ $user->role->avatarColor() }}">
                                {{ strtoupper(substr($user->name, 0, 1)) }}
                            </div>
                            <div>
                                <span class="tbl-name">{{ $user->name }}</span>
                                <div class="small text-muted"><i class="bi bi-person-badge me-1"></i>{{ $user->username }}</div>
                            </div>
                        </div>
                    </td>
                    <td class="text-muted">
                        {{ $user->email }}
                        @if($user->phone)<div class="small"><i class="bi bi-telephone me-1"></i>{{ \App\Support\Phone::format($user->phone) }}</div>@endif
                    </td>
                    <td>
                        <span class="role-pill role-pill-{{ $user->role->value }}">
                            {{ $user->roleLabel() }}
                        </span>
                    </td>
                    <td class="text-muted">
                        @if($user->eduClass)
                            {{ $user->eduClass->name }}
                            @if($user->section) &mdash; {{ $user->section->name }} @endif
                        @else
                            <span class="text-muted">—</span>
                        @endif
                    </td>
                    <td>
                        <span class="tbl-status-dot {{ $user->status?->value ?? 'active' }}">
                            {{ ucfirst($user->status?->value ?? 'active') }}
                        </span>
                    </td>
                    <td class="text-muted">{{ $user->created_at->format('d M Y') }}</td>
                    <td class="text-nowrap">
                        <a href="{{ route('admin.users.edit', $user) }}" class="btn btn-sm btn-outline-primary border-0 rounded-2 px-2 py-1" title="Edit">
                            <i class="bi bi-pencil"></i>
                        </a>
                        <form method="POST" action="{{ route('admin.users.destroy', $user) }}" class="d-inline"
                              onsubmit="return confirm('Remove {{ addslashes($user->name) }}?')">
                            @csrf @method('DELETE')
                            <button type="submit" class="btn btn-sm btn-outline-danger border-0 rounded-2 px-2 py-1">
                                <i class="bi bi-trash3"></i>
                            </button>
                        </form>
                    </td>
                </tr>
                @empty
                <tr>
                    <td colspan="8" class="text-center py-5 text-muted">
                        <i class="bi bi-people d-block fs-2 mb-2 opacity-25"></i>
                        No users found.
                        <button class="btn btn-link btn-sm p-0 ms-1" data-bs-toggle="offcanvas" data-bs-target="#addUserPanel">
                            Add your first member
                        </button>
                    </td>
                </tr>
                @endforelse
            </tbody>
        </table>
    </div>

    {{-- Footer: count + pagination --}}
    @if($users->total() > 0)
    <div class="tbl-footer">
        <span class="tbl-count">
            Showing {{ $users->firstItem() }}–{{ $users->lastItem() }} of {{ $users->total() }} members
        </span>
        {{ $users->links('pagination::bootstrap-5') }}
    </div>
    @endif

</div>

{{-- ── OFFCANVAS: Add User ──────────────────────────────────── --}}
<div class="offcanvas offcanvas-end side-panel" tabindex="-1" id="addUserPanel">
    <div class="side-panel-header">
        <h5 class="side-panel-title"><i class="bi bi-person-plus me-2 text-army"></i>Add New Member</h5>
        <button type="button" class="btn-close" data-bs-dismiss="offcanvas"></button>
    </div>
    <div class="side-panel-body">
        <form action="{{ route('admin.users.store') }}" method="POST" id="addUserForm">
            @csrf

            <div class="mb-3">
                <label class="mod-form-label">Role <span class="text-danger">*</span></label>
                <select name="role" class="mod-form-select" id="roleSelect" required>
                    <option value="">— Select Role —</option>
                    <option value="teacher"  {{ old('role') === 'teacher'  ? 'selected' : '' }}>Teacher</option>
                    <option value="student"  {{ old('role') === 'student'  ? 'selected' : '' }}>Student</option>
                    <option value="employee" {{ old('role') === 'employee' ? 'selected' : '' }}>Employee</option>
                    <option value="parent"   {{ old('role') === 'parent'   ? 'selected' : '' }}>Parent / Guardian</option>
                </select>
            </div>

            <div class="mb-3">
                <label class="mod-form-label">Full Name <span class="text-danger">*</span></label>
                <input type="text" name="name" class="mod-form-input" placeholder="e.g. Rahul Sharma"
                       value="{{ old('name') }}" required>
            </div>

            <div class="mb-3">
                <label class="mod-form-label">Email Address</label>
                <input type="email" name="email" class="mod-form-input" placeholder="Optional - user@example.com"
                       value="{{ old('email') }}">
            </div>

            <div class="mb-3">
                <label class="mod-form-label">Mobile Number</label>
                <input type="tel" name="phone" class="mod-form-input" inputmode="tel" maxlength="20"
                       placeholder="10-digit mobile, e.g. 98765 43210" value="{{ old('phone') }}">
                <div class="form-text">A Login ID is created automatically - they can log in with it, their email or this mobile.</div>
            </div>

            <div class="mb-3">
                <label class="mod-form-label">Password <span class="text-danger">*</span></label>
                <input type="password" name="password" class="mod-form-input" placeholder="Min. 8 characters" required>
            </div>

            {{-- Class/Section — only for students --}}
            <div id="classFields" class="d-none">
                @if($classes->isEmpty())
                    <div class="alert alert-warning py-2 px-3 small mb-3">
                        <i class="bi bi-exclamation-triangle me-1"></i>No classes created yet —
                        <a href="{{ route('admin.classes.index') }}">create one first</a> to assign this student to a class.
                    </div>
                @else
                <div class="mb-3">
                    <label class="mod-form-label">Class</label>
                    <select name="edu_class_id" class="mod-form-select" id="classSelect2">
                        <option value="">— Select Class —</option>
                        @foreach($classes as $cls)
                            <option value="{{ $cls->id }}"
                                    data-sections="{{ $cls->sections->map(fn($s) => ['id'=>$s->id,'name'=>$s->name])->toJson() }}"
                                    {{ old('edu_class_id') == $cls->id ? 'selected' : '' }}>
                                {{ $cls->name }}
                            </option>
                        @endforeach
                    </select>
                </div>
                <div class="mb-3">
                    <label class="mod-form-label">Section</label>
                    <select name="section_id" class="mod-form-select" id="sectionSelect2">
                        <option value="">— Select Section —</option>
                    </select>
                </div>
                @endif
            </div>

            <div class="d-grid mt-4">
                <button type="submit" class="mod-btn-primary">
                    <i class="bi bi-person-check me-1"></i> Add Member
                </button>
            </div>
        </form>

        <hr class="my-4">

        {{-- Download CSV Template --}}
        <div class="text-center">
            <p class="text-muted small mb-2">Need to add many users at once?</p>
            <button onclick="downloadTemplate()" class="btn-import">
                <i class="bi bi-file-earmark-arrow-down me-1"></i> Download CSV Template
            </button>
        </div>
    </div>
</div>

{{-- ── MODAL: Import CSV ────────────────────────────────────── --}}
<div class="modal fade" id="importModal" tabindex="-1">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content border-0 rounded-4 shadow">
            <div class="modal-header border-0 pb-0 px-4 pt-4">
                <h5 class="modal-title fw-bold">
                    <i class="bi bi-cloud-upload text-army me-2"></i>Import Users from CSV
                </h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <div class="modal-body px-4 pb-4">

                {{-- Instructions --}}
                <div class="mod-alert mod-alert-success mb-3" style="font-size:.82rem;">
                    <i class="bi bi-info-circle me-1"></i>
                    CSV columns: <strong>Name, Email, Role, Password, Phone</strong> (Role = teacher/student/employee/parent; Email and Phone optional - every user gets a Login ID)
                </div>

                <form action="{{ route('admin.users.import') }}" method="POST" enctype="multipart/form-data">
                    @csrf
                    <div class="import-zone mb-3" onclick="document.getElementById('importFile').click()">
                        <div class="import-zone-icon"><i class="bi bi-file-earmark-spreadsheet"></i></div>
                        <div class="import-zone-text">Click to choose CSV file</div>
                        <div class="text-muted" style="font-size:.75rem;">Max size: 2MB &bull; .csv format</div>
                        <input type="file" name="file" id="importFile" class="d-none" accept=".csv,.txt"
                               onchange="document.getElementById('importFileName').textContent = this.files[0]?.name || ''">
                    </div>
                    <p id="importFileName" class="text-center text-muted small mb-3"></p>

                    <div class="d-flex gap-2">
                        <button type="button" class="btn btn-outline-secondary flex-fill rounded-3" onclick="downloadTemplate()">
                            <i class="bi bi-download me-1"></i>Template
                        </button>
                        <button type="submit" class="btn btn-army flex-fill rounded-3">
                            <i class="bi bi-cloud-upload me-1"></i>Import Now
                        </button>
                    </div>
                </form>
            </div>
        </div>
    </div>
</div>

@endsection

@push('scripts')
<script>
// Role → show/hide class fields
document.getElementById('roleSelect').addEventListener('change', function () {
    document.getElementById('classFields').classList.toggle('d-none', this.value !== 'student');
});

// Class → populate sections (elements only exist once at least one class has been created)
document.getElementById('classSelect2')?.addEventListener('change', function () {
    const sec = document.getElementById('sectionSelect2');
    sec.innerHTML = '<option value="">— Select Section —</option>';
    const sections = JSON.parse(this.options[this.selectedIndex]?.dataset?.sections || '[]');
    sections.forEach(s => {
        const o = document.createElement('option');
        o.value = s.id; o.textContent = s.name;
        sec.appendChild(o);
    });
});

// Download CSV template
function downloadTemplate() {
    const rows = [
        ['Name', 'Email', 'Role', 'Password', 'Phone'],
        ['Rahul Sharma', 'rahul@school.in', 'student', 'pass@123', ''],
        ['Priya Gupta',  'priya@school.in', 'teacher', 'pass@123', '9876543210'],
        ['Suresh Sharma', 'suresh@gmail.com', 'parent', 'pass@123', '9123456780'],
    ];
    const csv  = rows.map(r => r.map(v => `"${v}"`).join(',')).join('\n');
    const blob = new Blob([csv], { type: 'text/csv' });
    const a    = document.createElement('a');
    a.href = URL.createObjectURL(blob);
    a.download = 'users_import_template.csv';
    a.click();
}
</script>
@endpush
