@extends('layouts.app')

@section('title', 'Plans & Modules')
@section('page_title', 'Plans & Modules')

@section('content')

    <div class="d-flex justify-content-between align-items-start flex-wrap gap-3 mb-4">
        <div>
            <h1 class="dash-title mb-1">Plans &amp; modules</h1>
            <p class="dash-subtitle mb-0">What each subscription includes: modules, student and staff limits, and validity.</p>
        </div>
        <button type="button" class="btn btn-primary" data-bs-toggle="modal" data-bs-target="#newPlanModal">
            <i class="bi bi-plus-lg me-1"></i> New plan
        </button>
    </div>

    @if(session('success'))
        <div class="alert alert-success alert-dismissible fade show mb-4">
            <i class="bi bi-check-circle-fill me-2"></i>{{ session('success') }}
            <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
        </div>
    @endif
    @if($errors->has('plan'))
        <div class="alert alert-danger mb-4"><i class="bi bi-exclamation-triangle me-2"></i>{{ $errors->first('plan') }}</div>
    @endif

    {{-- ── Plan cards ───────────────────────────────────────────── --}}
    <div class="row g-4 mb-4">
        @foreach($plans as $plan)
            <div class="col-md-6 col-xl-4">
                <div class="plan-card {{ $plan->is_default ? 'plan-card-default' : '' }}">
                    <div class="d-flex justify-content-between align-items-start gap-2">
                        <div>
                            <h5 class="plan-card-name">{{ $plan->name }}</h5>
                            <div class="plan-card-desc">{{ $plan->description ?: ' ' }}</div>
                        </div>
                        @if($plan->is_default)
                            <span class="status-pill" style="background:var(--t-primary-soft);color:var(--t-primary)">Default</span>
                        @else
                            <span class="status-pill status-pill-active">Available</span>
                        @endif
                    </div>

                    <div class="plan-card-price">
                        @if($plan->price === null)
                            <span class="plan-price-amount">Custom</span>
                        @elseif((float) $plan->price === 0.0)
                            <span class="plan-price-amount">Free</span>
                            <span class="plan-price-period">{{ $plan->duration_days ? 'for '.$plan->duration_days.' days' : '' }}</span>
                        @else
                            <span class="plan-price-amount">₹{{ number_format((float) $plan->price) }}</span>
                            <span class="plan-price-period">{{ $plan->periodLabel() }}</span>
                        @endif
                    </div>

                    <ul class="plan-card-facts">
                        <li><i class="bi bi-mortarboard"></i>
                            {{ $plan->max_students === null ? 'Unlimited students' : 'Up to '.$plan->max_students.' students' }}</li>
                        <li><i class="bi bi-person-workspace"></i>
                            {{ $plan->max_staff === null ? 'Unlimited staff' : 'Up to '.$plan->max_staff.' staff' }}
                            <span class="text-muted">(teachers + employees)</span></li>
                        <li><i class="bi bi-calendar-event"></i>
                            {{ $plan->duration_days === null ? 'Never expires' : 'Valid '.$plan->duration_days.' days' }}</li>
                        <li><i class="bi bi-building"></i>
                            {{ $plan->institutes_count }} {{ \Illuminate\Support\Str::plural('institute', $plan->institutes_count) }}</li>
                    </ul>

                    <div class="plan-card-chips">
                        @foreach($plan->moduleKeys() as $key)
                            <span class="module-chip {{ in_array($key, $disabled, true) ? 'module-chip-off' : '' }}"
                                  @if(in_array($key, $disabled, true)) title="Switched off for everyone in Modules below" @endif>
                                {{ \App\Support\Modules::label($key) }}
                            </span>
                        @endforeach
                        @if(empty($plan->moduleKeys()))
                            <span class="text-muted small">Core features only</span>
                        @endif
                    </div>

                    <div class="plan-card-actions">
                        <a href="{{ route('superadmin.plans.edit', $plan) }}" class="btn btn-sm btn-outline-secondary">
                            <i class="bi bi-pencil me-1"></i>Edit
                        </a>
                        <form method="POST" action="{{ route('superadmin.plans.destroy', $plan) }}"
                              onsubmit="return confirm('Delete the {{ addslashes($plan->name) }} plan?')">
                            @csrf @method('DELETE')
                            <button type="submit" class="btn btn-sm btn-link text-danger text-decoration-none"
                                    {{ $plan->institutes_count || $plan->is_default ? 'disabled' : '' }}
                                    title="{{ $plan->is_default ? 'The default plan cannot be deleted' : ($plan->institutes_count ? 'In use by institutes' : 'Delete') }}">
                                <i class="bi bi-trash me-1"></i>Delete
                            </button>
                        </form>
                    </div>
                </div>
            </div>
        @endforeach
    </div>

    {{-- ── Platform-wide module switches ────────────────────────── --}}
    <div class="mod-card p-4" id="modules">
        <div class="d-flex justify-content-between align-items-start flex-wrap gap-2 mb-3">
            <div>
                <h5 class="fw-bold mb-1">Modules</h5>
                <p class="text-muted small mb-0">Switch a module off to hide it for every institute, whatever their plan.</p>
            </div>
            <span class="text-muted small"><i class="bi bi-shield-check me-1"></i>Dashboard, users, classes, sessions and promotion are always on</span>
        </div>

        <form method="POST" action="{{ route('superadmin.plans.modules') }}" id="modulesForm">
            @csrf @method('PATCH')
            <div class="module-grid">
                @foreach(\App\Support\Modules::ALL as $key => [$label, $icon, $desc])
                    @php $on = ! in_array($key, $disabled, true); @endphp
                    <label class="module-tile {{ $on ? '' : 'module-tile-off' }}">
                        <span class="module-tile-icon"><i class="bi {{ $icon }}"></i></span>
                        <span class="module-tile-text">
                            <span class="module-tile-name">{{ $label }}</span>
                            <span class="module-tile-desc">{{ $desc }}</span>
                        </span>
                        <span class="form-check form-switch m-0">
                            <input class="form-check-input" type="checkbox" role="switch" name="enabled[]" value="{{ $key }}"
                                   {{ $on ? 'checked' : '' }} onchange="document.getElementById('modulesForm').submit()">
                        </span>
                    </label>
                @endforeach
            </div>
            <noscript><button type="submit" class="btn btn-primary mt-3">Save</button></noscript>
        </form>
    </div>

    {{-- ── New plan modal ───────────────────────────────────────── --}}
    <div class="modal fade" id="newPlanModal" tabindex="-1">
        <div class="modal-dialog modal-lg modal-dialog-scrollable">
            <div class="modal-content border-0">
                <form method="POST" action="{{ route('superadmin.plans.store') }}">
                    @csrf
                    <div class="modal-header">
                        <h5 class="modal-title fw-bold"><i class="bi bi-gem me-2 text-primary"></i>New plan</h5>
                        <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
                    </div>
                    <div class="modal-body">
                        @include('superadmin.plans._form', ['plan' => new \App\Models\Plan])
                    </div>
                    <div class="modal-footer">
                        <button type="button" class="btn btn-outline-secondary" data-bs-dismiss="modal">Cancel</button>
                        <button type="submit" class="btn btn-primary"><i class="bi bi-check-lg me-1"></i>Create plan</button>
                    </div>
                </form>
            </div>
        </div>
    </div>

@endsection

@push('scripts')
<script>
    // Re-open the New plan modal if its form came back with errors
    @if($errors->any() && ! $errors->has('plan'))
        document.addEventListener('DOMContentLoaded', () => new bootstrap.Modal(document.getElementById('newPlanModal')).show());
    @endif
</script>
@include('superadmin.plans._picker_script')
@endpush
