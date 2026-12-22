@extends('layouts.app')

@section('title', 'Edit Plan')
@section('page_title', 'Edit Plan')

@section('content')

    <nav aria-label="breadcrumb" class="mb-4">
        <ol class="breadcrumb">
            <li class="breadcrumb-item"><a href="{{ route('superadmin.plans.index') }}">Plans</a></li>
            <li class="breadcrumb-item active">{{ $plan->name }}</li>
        </ol>
    </nav>

    <div class="row">
        <div class="col-lg-8 col-xl-7">
            <div class="card border-0 shadow-sm">
                <div class="card-section-head">
                    <span class="card-section-title"><i class="bi bi-gem me-2 text-primary"></i>Edit {{ $plan->name }}</span>
                </div>
                <div class="card-body">
                    <form method="POST" action="{{ route('superadmin.plans.update', $plan) }}">
                        @csrf @method('PATCH')
                        @include('superadmin.plans._form')
                        <div class="alert alert-warning small py-2">
                            <i class="bi bi-info-circle me-1"></i>
                            New limits apply to every institute on this plan right away. Existing users are never removed -
                            an institute already over a lowered limit just can't add more.
                        </div>
                        <div class="d-flex gap-2">
                            <button type="submit" class="btn btn-primary"><i class="bi bi-check-lg me-1"></i>Save Plan</button>
                            <a href="{{ route('superadmin.plans.index') }}" class="btn btn-outline-secondary">Cancel</a>
                        </div>
                    </form>
                </div>
            </div>
        </div>
    </div>

@endsection

@push('scripts')
@include('superadmin.plans._picker_script')
@endpush
