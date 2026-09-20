@extends('layouts.app')

@section('title', 'Edit — ' . $institute->name)
@section('page_title', 'Edit Institute')

@section('content')

    {{-- Breadcrumb --}}
    <nav aria-label="breadcrumb" class="mb-4">
        <ol class="breadcrumb">
            <li class="breadcrumb-item"><a href="{{ route('superadmin.dashboard') }}">Dashboard</a></li>
            <li class="breadcrumb-item"><a href="{{ route('superadmin.institutes.index') }}">Institutes</a></li>
            <li class="breadcrumb-item"><a href="{{ route('superadmin.institutes.show', $institute) }}">{{ $institute->name }}</a></li>
            <li class="breadcrumb-item active">Edit</li>
        </ol>
    </nav>

    <div class="row justify-content-center">
        <div class="col-lg-7">

            <div class="card border-0 shadow-sm">
                <div class="card-header bg-white border-bottom py-3">
                    <h6 class="fw-bold mb-0">Edit Institute</h6>
                    <p class="text-muted small mb-0">Update the details for {{ $institute->name }}</p>
                </div>

                <div class="card-body p-4">

                    @if($errors->any())
                        <div class="alert alert-danger">
                            <ul class="mb-0 ps-3">
                                @foreach($errors->all() as $error)
                                    <li>{{ $error }}</li>
                                @endforeach
                            </ul>
                        </div>
                    @endif

                    <form method="POST" action="{{ route('superadmin.institutes.update', $institute) }}">
                        @csrf
                        @method('PUT')

                        {{-- Institution Type --}}
                        <div class="mb-4">
                            <label class="form-label fw-medium">Institution Type <span class="text-danger">*</span></label>
                            <div class="row g-2">
                                @foreach([
                                    ['school',     'School',         'bi-building',       '#0369A1'],
                                    ['college',    'College',        'bi-bank',           '#15803D'],
                                    ['coaching',   'Coaching Center','bi-mortarboard-fill','#B45309'],
                                    ['university', 'University',     'bi-book-half',      '#6D28D9'],
                                ] as [$val, $label, $icon, $clr])
                                    <div class="col-6 col-md-3">
                                        <input type="radio" class="btn-check" name="type"
                                               id="type_{{ $val }}" value="{{ $val }}"
                                               {{ old('type', $institute->type ?? 'school') === $val ? 'checked' : '' }}>
                                        <label class="btn btn-outline-secondary w-100 d-flex flex-column align-items-center py-3 gap-1"
                                               for="type_{{ $val }}"
                                               style="border-radius:12px;font-size:0.8rem;font-weight:600;">
                                            <i class="bi {{ $icon }} fs-4" style="color:{{ $clr }}"></i>
                                            <span>{{ $label }}</span>
                                        </label>
                                    </div>
                                @endforeach
                            </div>
                            @error('type')<div class="text-danger small mt-1">{{ $message }}</div>@enderror
                        </div>

                        <div class="mb-3">
                            <label for="name" class="form-label fw-medium">Institute Name <span class="text-danger">*</span></label>
                            <input
                                type="text"
                                id="name"
                                name="name"
                                class="form-control @error('name') is-invalid @enderror"
                                value="{{ old('name', $institute->name) }}"
                                required
                                autofocus
                            >
                            @error('name')<div class="invalid-feedback">{{ $message }}</div>@enderror
                        </div>

                        <div class="mb-3">
                            <label for="email" class="form-label fw-medium">Official Email <span class="text-danger">*</span></label>
                            <input
                                type="email"
                                id="email"
                                name="email"
                                class="form-control @error('email') is-invalid @enderror"
                                value="{{ old('email', $institute->email) }}"
                                required
                            >
                            @error('email')<div class="invalid-feedback">{{ $message }}</div>@enderror
                        </div>

                        <div class="mb-3">
                            <label for="phone" class="form-label fw-medium">Phone Number</label>
                            <input
                                type="text"
                                id="phone"
                                name="phone"
                                class="form-control @error('phone') is-invalid @enderror"
                                value="{{ old('phone', $institute->phone) }}"
                            >
                            @error('phone')<div class="invalid-feedback">{{ $message }}</div>@enderror
                        </div>

                        <div class="mb-4">
                            <label for="status" class="form-label fw-medium">Status <span class="text-danger">*</span></label>
                            <select id="status" name="status" class="form-select @error('status') is-invalid @enderror">
                                <option value="active"   {{ old('status', $institute->status) === 'active'   ? 'selected' : '' }}>Active</option>
                                <option value="inactive" {{ old('status', $institute->status) === 'inactive' ? 'selected' : '' }}>Inactive</option>
                            </select>
                            @error('status')<div class="invalid-feedback">{{ $message }}</div>@enderror
                        </div>

                        <div class="d-flex gap-2">
                            <button type="submit" class="btn btn-primary px-4">
                                <i class="bi bi-check-lg me-1"></i> Update Institute
                            </button>
                            <a href="{{ route('superadmin.institutes.show', $institute) }}" class="btn btn-outline-secondary">Cancel</a>
                        </div>

                    </form>

                </div>
            </div>

        </div>
    </div>

@endsection
