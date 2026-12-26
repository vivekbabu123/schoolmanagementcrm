@extends('layouts.app')

@section('title', 'Institutes')
@section('page_title', 'Institutes')

@section('content')

    @php $demo = \App\Actions\CreateDemoInstituteAction::find(); @endphp
    <div class="d-flex flex-wrap align-items-start justify-content-between gap-3 mb-4">
        <div>
            <h1 class="dash-title mb-1">Institutes</h1>
            <p class="dash-subtitle mb-0">Every school, its plan, limits and status.</p>
        </div>
        {{-- Sample school for sales demos; only the demo school is ever replaced --}}
        <form method="POST" action="{{ route('superadmin.demo-school.store') }}" id="demoSchoolForm"
              onsubmit="return confirm({{ $demo ? "'Reset the demo school? All its sample data is deleted and built again. Real schools are not touched.'" : "'Create a demo school with about 200 sample students?'" }}) && (this.querySelector('button').disabled = true, this.querySelector('button').innerHTML = 'Building... please wait', true)">
            @csrf
            <button type="submit" class="btn btn-outline-primary">
                <i class="bi bi-{{ $demo ? 'arrow-repeat' : 'magic' }} me-1"></i>{{ $demo ? 'Reset demo school' : 'Create demo school' }}
            </button>
        </form>
    </div>

    @if(session('success'))
        <div class="alert alert-success alert-dismissible fade show border-0 rounded-3 mb-4" role="alert">
            <i class="bi bi-check-circle-fill me-2"></i>{{ session('success') }}
            <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
        </div>
    @endif
    @if($errors->any())
        <div class="alert alert-danger border-0 rounded-3 mb-4">
            <i class="bi bi-exclamation-triangle-fill me-2"></i>{{ $errors->first() }}
        </div>
    @endif

    <div class="card border-0 shadow-sm rounded-4">
        <form method="GET" class="list-toolbar">
            <div class="list-search">
                <i class="bi bi-search"></i>
                <input type="search" name="search" value="{{ request('search') }}" class="form-control"
                       placeholder="Search name, code, email or phone">
            </div>
            <select name="status" class="form-select list-filter" onchange="this.form.submit()">
                <option value="">All statuses</option>
                @foreach(['active' => 'Active', 'pending' => 'Pending', 'inactive' => 'Suspended'] as $value => $label)
                    <option value="{{ $value }}" @selected(request('status') === $value)>{{ $label }}</option>
                @endforeach
            </select>
            {{-- Columns picker + Print (public/assets/js/table-tools.js) --}}
            <div data-table-tools="institutesTable" class="ms-auto"></div>
        </form>

        <div class="table-responsive">
            <table class="table-modern list-table w-100" id="institutesTable" data-print-title="Institutes">
                <thead>
                    <tr>
                        <th class="ps-4" data-no-toggle>Institute</th>
                        <th data-hidden>Type</th>
                        <th>Plan</th>
                        <th class="text-end">Students</th>
                        <th class="text-end">Staff</th>
                        <th class="text-center">Online</th>
                        <th class="text-center">Devices / user</th>
                        <th>Expires</th>
                        <th>Status</th>
                        <th data-hidden>Registered</th>
                        <th class="text-end pe-4" data-no-toggle data-no-print></th>
                    </tr>
                </thead>
                <tbody>
                    @forelse($institutes as $institute)
                        @php
                            $isPending  = $institute->status === \App\Enums\Status::Pending;
                            $studentMax = $institute->studentLimit();
                            $staffMax   = $institute->staffLimit();
                            $onlineNow  = (int) ($online[$institute->id] ?? 0);
                        @endphp
                        <tr>
                            <td class="ps-4">
                                <a href="{{ route('superadmin.institutes.show', $institute) }}" class="list-name">
                                    {{ $institute->name }}
                                    @if($institute->created_at->gt(now()->subDays(7)))
                                        <span class="badge bg-success bg-opacity-10 text-success fw-normal ms-1">New</span>
                                    @endif
                                </a>
                                <div class="list-sub">{{ $institute->receiptPrefix() }} · {{ $institute->email }}</div>
                            </td>
                            <td class="nowrap small">{{ $institute->typeLabel() }}</td>
                            <td class="nowrap">{{ $institute->plan?->name ?? '—' }}</td>
                            <td class="text-end nowrap">
                                <span class="fw-semibold {{ $studentMax !== null && $institute->students_count >= $studentMax ? 'text-danger' : '' }}">{{ $institute->students_count }}</span><span class="text-muted small"> / {{ \App\Models\Plan::limitLabel($studentMax) }}</span>
                            </td>
                            <td class="text-end nowrap">
                                <span class="fw-semibold {{ $staffMax !== null && $institute->staff_count >= $staffMax ? 'text-danger' : '' }}">{{ $institute->staff_count }}</span><span class="text-muted small"> / {{ \App\Models\Plan::limitLabel($staffMax) }}</span>
                            </td>
                            <td class="text-center">
                                <span class="online-pill {{ $onlineNow ? 'is-on' : '' }}">{{ $onlineNow }}</span>
                            </td>
                            <td class="text-center">{{ $institute->max_devices }}</td>
                            <td class="nowrap">
                                @if($institute->plan_expires_at)
                                    <span class="{{ $institute->planExpired() ? 'text-danger fw-semibold' : ($institute->planDaysLeft() <= 15 ? 'text-warning fw-semibold' : '') }}">
                                        {{ $institute->plan_expires_at->format('j M Y') }}
                                    </span>
                                    @if($institute->planExpired())
                                        <div class="text-xs text-danger">Expired</div>
                                    @elseif($institute->planDaysLeft() <= 15)
                                        <div class="text-xs text-warning">{{ $institute->planDaysLeft() }} days left</div>
                                    @endif
                                @elseif($isPending)
                                    <span class="text-muted small">On approval</span>
                                @else
                                    <span class="text-muted">Never</span>
                                @endif
                            </td>
                            <td>
                                @if($isPending)
                                    <span class="status-pill status-pill-pending">Pending</span>
                                @elseif($institute->isActive())
                                    <span class="status-pill status-pill-active">Active</span>
                                @else
                                    <span class="status-pill status-pill-blocked">Suspended</span>
                                @endif
                            </td>
                            <td class="text-muted small nowrap">{{ $institute->created_at->format('d M Y') }}</td>
                            <td class="text-end pe-4">
                                <div class="dropdown">
                                    <button type="button" class="kebab-btn" data-bs-toggle="dropdown" aria-expanded="false"
                                            data-bs-popper-config='{"strategy":"fixed"}' aria-label="Actions for {{ $institute->name }}">
                                        <i class="bi bi-three-dots"></i>
                                    </button>
                                    <ul class="dropdown-menu dropdown-menu-end row-menu">
                                        <li>
                                            <a class="dropdown-item" href="{{ route('superadmin.institutes.show', $institute) }}">
                                                <i class="bi bi-eye"></i>View details
                                            </a>
                                        </li>
                                        <li>
                                            <button type="button" class="dropdown-item js-edit-plan"
                                                    data-action="{{ route('superadmin.institutes.plan', $institute) }}"
                                                    data-name="{{ $institute->name }}"
                                                    data-plan="{{ $institute->plan_id }}"
                                                    data-expires="{{ $institute->plan_expires_at?->format('Y-m-d') }}"
                                                    data-devices="{{ $institute->max_devices }}"
                                                    data-students="{{ $institute->student_limit }}"
                                                    data-staff="{{ $institute->staff_limit }}">
                                                <i class="bi bi-pencil"></i>Edit plan &amp; limits
                                            </button>
                                        </li>
                                        <li>
                                            <a class="dropdown-item" href="{{ route('superadmin.sessions.index', ['institute' => $institute->id]) }}">
                                                <i class="bi bi-display"></i>Logged-in devices
                                            </a>
                                        </li>
                                        <li>
                                            <form method="POST" action="{{ route('superadmin.institutes.logout-all', $institute) }}"
                                                  onsubmit="return confirm('Log out every user of {{ addslashes($institute->name) }} from every device?')">
                                                @csrf
                                                <button type="submit" class="dropdown-item"><i class="bi bi-box-arrow-right"></i>Log out everyone</button>
                                            </form>
                                        </li>
                                        <li><hr class="dropdown-divider"></li>
                                        <li>
                                            <a class="dropdown-item" href="{{ route('superadmin.institutes.edit', $institute) }}">
                                                <i class="bi bi-building-gear"></i>Edit details
                                            </a>
                                        </li>
                                        @if($isPending)
                                            <li>
                                                <form method="POST" action="{{ route('superadmin.institutes.approve', $institute) }}"
                                                      onsubmit="return confirm('Approve {{ addslashes($institute->name) }}? They will be able to log in and use the platform.')">
                                                    @csrf
                                                    <button type="submit" class="dropdown-item text-success"><i class="bi bi-check-circle"></i>Approve</button>
                                                </form>
                                            </li>
                                        @else
                                            <li>
                                                <form method="POST" action="{{ route('superadmin.institutes.toggle-status', $institute) }}"
                                                      onsubmit="return confirm('{{ $institute->isActive() ? 'Suspend' : 'Activate' }} {{ addslashes($institute->name) }}?{{ $institute->isActive() ? ' Everyone is logged out and nobody can log in until you activate it again.' : '' }}')">
                                                    @csrf
                                                    @if($institute->isActive())
                                                        <button type="submit" class="dropdown-item"><i class="bi bi-slash-circle"></i>Suspend</button>
                                                    @else
                                                        <button type="submit" class="dropdown-item text-success"><i class="bi bi-check-circle"></i>Activate</button>
                                                    @endif
                                                </form>
                                            </li>
                                        @endif
                                        <li>
                                            <form method="POST" action="{{ route('superadmin.institutes.destroy', $institute) }}"
                                                  onsubmit="return confirm('PERMANENTLY delete {{ addslashes($institute->name) }}?\n\nAll of its users (admins, teachers, students, parents), classes, attendance, exams, fee and payment records, and uploaded files will be erased. This cannot be undone.')">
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
                            <td colspan="11" class="text-center text-muted py-5">
                                <i class="bi bi-building d-block fs-2 mb-2 text-secondary"></i>
                                @if(request()->hasAny(['search', 'status']))
                                    No institutes match. <a href="{{ route('superadmin.institutes.index') }}">Clear filters</a>
                                @else
                                    No institutes yet. Institutes are created when schools register.
                                @endif
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        <div class="list-footer">
            <span class="text-muted small">
                {{ $institutes->total() ? $institutes->firstItem().'–'.$institutes->lastItem().' of '.$institutes->total() : '0 institutes' }}
            </span>
            @if($institutes->hasPages())
                {{ $institutes->links('pagination::simple-bootstrap-5') }}
            @endif
        </div>
    </div>

    {{-- Edit plan & limits: one modal, filled from the clicked row --}}
    <div class="modal fade" id="planModal" tabindex="-1" aria-labelledby="planModalTitle" aria-hidden="true">
        <div class="modal-dialog modal-dialog-centered">
            <form method="POST" class="modal-content" id="planForm">
                @csrf @method('PATCH')
                <div class="modal-header">
                    <div>
                        <h5 class="modal-title" id="planModalTitle">Edit plan &amp; limits</h5>
                        <div class="text-muted small" id="planModalName"></div>
                    </div>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                </div>
                <div class="modal-body">
                    <div class="row g-3">
                        <div class="col-12">
                            <label class="form-label fw-medium" for="pmPlan">Plan</label>
                            <select name="plan_id" id="pmPlan" class="form-select" required>
                                @foreach($plans as $p)
                                    <option value="{{ $p->id }}" data-days="{{ $p->duration_days }}"
                                            data-students="{{ $p->max_students }}" data-staff="{{ $p->max_staff }}">
                                        {{ $p->name }} — {{ \App\Models\Plan::limitLabel($p->max_students) }} students, {{ \App\Models\Plan::limitLabel($p->max_staff) }} staff
                                    </option>
                                @endforeach
                            </select>
                        </div>
                        <div class="col-sm-6">
                            <label class="form-label fw-medium" for="pmExpires">Expires on</label>
                            <input type="date" name="plan_expires_at" id="pmExpires" class="form-control">
                            <div class="form-text">
                                Blank = never. <a href="#" id="pmExtend">Today + plan validity</a>
                            </div>
                        </div>
                        <div class="col-sm-6">
                            <label class="form-label fw-medium" for="pmDevices">Devices per user</label>
                            <input type="number" name="max_devices" id="pmDevices" class="form-control" min="1" max="20" required>
                            <div class="form-text">Admins have no device limit.</div>
                        </div>
                        <div class="col-sm-6">
                            <label class="form-label fw-medium" for="pmStudents">Student limit</label>
                            <input type="number" name="student_limit" id="pmStudents" class="form-control" min="0">
                            <div class="form-text">Blank = use the plan's.</div>
                        </div>
                        <div class="col-sm-6">
                            <label class="form-label fw-medium" for="pmStaff">Staff limit</label>
                            <input type="number" name="staff_limit" id="pmStaff" class="form-control" min="0">
                            <div class="form-text">Teachers + employees. Blank = plan's.</div>
                        </div>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-light" data-bs-dismiss="modal">Cancel</button>
                    <button type="submit" class="btn btn-primary"><i class="bi bi-check-lg me-1"></i>Save</button>
                </div>
            </form>
        </div>
    </div>

@endsection

@push('scripts')
<script>
(function () {
    const modalEl = document.getElementById('planModal');
    if (!modalEl) return;
    const modal   = new bootstrap.Modal(modalEl);
    const form    = document.getElementById('planForm');
    const plan    = document.getElementById('pmPlan');
    const expires = document.getElementById('pmExpires');
    const f = id => document.getElementById(id);

    // Placeholders show the selected plan's own limits.
    function syncPlaceholders() {
        const o = plan.selectedOptions[0];
        const lbl = v => v === '' ? 'Unlimited' : v;
        f('pmStudents').placeholder = 'Plan: ' + lbl(o.dataset.students);
        f('pmStaff').placeholder    = 'Plan: ' + lbl(o.dataset.staff);
    }
    plan.addEventListener('change', syncPlaceholders);

    f('pmExtend').addEventListener('click', function (e) {
        e.preventDefault();
        const days = parseInt(plan.selectedOptions[0].dataset.days, 10);
        if (!days) { expires.value = ''; return; }
        const d = new Date();
        d.setDate(d.getDate() + days);
        expires.value = d.toISOString().slice(0, 10);
    });

    document.querySelectorAll('.js-edit-plan').forEach(function (btn) {
        btn.addEventListener('click', function () {
            const d = btn.dataset;
            form.action = d.action;
            f('planModalName').textContent = d.name;
            plan.value          = d.plan;
            expires.value       = d.expires || '';
            f('pmDevices').value  = d.devices || 1;
            f('pmStudents').value = d.students || '';
            f('pmStaff').value    = d.staff || '';
            syncPlaceholders();
            modal.show();
        });
    });
})();
</script>
@endpush
