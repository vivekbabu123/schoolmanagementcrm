@extends('layouts.app')

@section('title', 'Plans')
@section('page_title', 'Plans')

@section('content')

    <div class="dash-header">
        <h1 class="dash-title">Subscription Plans</h1>
        <p class="dash-subtitle">Set how many students and staff each plan allows, and how long it lasts.</p>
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

    <div class="row g-4">
        <div class="col-lg-8">
            <div class="card border-0 shadow-sm" style="overflow:hidden;">
                <div class="card-section-head">
                    <span class="card-section-title"><i class="bi bi-gem me-2 text-primary"></i>All Plans</span>
                </div>
                <div class="table-responsive">
                    <table class="table-modern w-100">
                        <thead>
                            <tr>
                                <th class="ps-4">Plan</th>
                                <th class="text-center">Students</th>
                                <th class="text-center">Staff</th>
                                <th>Validity</th>
                                <th>Price</th>
                                <th class="text-center">Institutes</th>
                                <th class="text-end pe-4">Actions</th>
                            </tr>
                        </thead>
                        <tbody>
                            @foreach($plans as $plan)
                                <tr>
                                    <td class="ps-4">
                                        <div class="fw-semibold text-nowrap">
                                            {{ $plan->name }}
                                            @if($plan->is_default)<span class="badge bg-primary ms-1">Default</span>@endif
                                        </div>
                                        @if($plan->description)<div class="text-muted text-xs">{{ $plan->description }}</div>@endif
                                    </td>
                                    <td class="text-center fw-semibold">{{ \App\Models\Plan::limitLabel($plan->max_students) }}</td>
                                    <td class="text-center fw-semibold">{{ \App\Models\Plan::limitLabel($plan->max_staff) }}</td>
                                    <td class="nowrap">{{ $plan->durationLabel() }}</td>
                                    <td class="nowrap">{{ $plan->price === null ? '—' : '₹'.number_format((float) $plan->price) }}</td>
                                    <td class="text-center">{{ $plan->institutes_count }}</td>
                                    <td class="text-end pe-4">
                                        <div class="row-actions">
                                            <a href="{{ route('superadmin.plans.edit', $plan) }}" class="btn btn-sm btn-outline-secondary" title="Edit">
                                                <i class="bi bi-pencil"></i>
                                            </a>
                                            <form method="POST" action="{{ route('superadmin.plans.destroy', $plan) }}"
                                                  onsubmit="return confirm('Delete the {{ addslashes($plan->name) }} plan?')">
                                                @csrf @method('DELETE')
                                                <button type="submit" class="btn btn-sm btn-outline-danger" title="Delete"
                                                        {{ $plan->institutes_count || $plan->is_default ? 'disabled' : '' }}>
                                                    <i class="bi bi-trash"></i>
                                                </button>
                                            </form>
                                        </div>
                                    </td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            </div>
        </div>

        <div class="col-lg-4">
            <div class="card border-0 shadow-sm">
                <div class="card-section-head">
                    <span class="card-section-title"><i class="bi bi-plus-circle me-2 text-primary"></i>New Plan</span>
                </div>
                <div class="card-body">
                    <form method="POST" action="{{ route('superadmin.plans.store') }}">
                        @csrf
                        @include('superadmin.plans._form', ['plan' => new \App\Models\Plan])
                        <button type="submit" class="btn btn-primary w-100"><i class="bi bi-check-lg me-1"></i>Create Plan</button>
                    </form>
                </div>
            </div>
        </div>
    </div>

@endsection
