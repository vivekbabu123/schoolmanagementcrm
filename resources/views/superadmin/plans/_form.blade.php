{{-- Shared fields for creating / editing a plan. Blank = unlimited / never expires. --}}
<div class="mb-3">
    <label class="form-label fw-medium">Plan Name <span class="text-danger">*</span></label>
    <input type="text" name="name" class="form-control @error('name') is-invalid @enderror"
           value="{{ old('name', $plan->name) }}" placeholder="e.g. Basic" maxlength="60" required>
    @error('name')<div class="invalid-feedback">{{ $message }}</div>@enderror
</div>
<div class="mb-3">
    <label class="form-label fw-medium">Description</label>
    <input type="text" name="description" class="form-control" maxlength="255"
           value="{{ old('description', $plan->description) }}" placeholder="Optional - shown to you only">
</div>
<div class="row g-3 mb-3">
    <div class="col-6">
        <label class="form-label fw-medium">Max Students</label>
        <input type="number" name="max_students" min="0" class="form-control @error('max_students') is-invalid @enderror"
               value="{{ old('max_students', $plan->max_students) }}" placeholder="Unlimited">
        @error('max_students')<div class="invalid-feedback">{{ $message }}</div>@enderror
    </div>
    <div class="col-6">
        <label class="form-label fw-medium">Max Staff</label>
        <input type="number" name="max_staff" min="0" class="form-control @error('max_staff') is-invalid @enderror"
               value="{{ old('max_staff', $plan->max_staff) }}" placeholder="Unlimited">
        @error('max_staff')<div class="invalid-feedback">{{ $message }}</div>@enderror
    </div>
</div>
<div class="row g-3 mb-3">
    <div class="col-6">
        <label class="form-label fw-medium">Validity (days)</label>
        <input type="number" name="duration_days" min="1" class="form-control @error('duration_days') is-invalid @enderror"
               value="{{ old('duration_days', $plan->duration_days) }}" placeholder="Never expires">
        @error('duration_days')<div class="invalid-feedback">{{ $message }}</div>@enderror
    </div>
    <div class="col-6">
        <label class="form-label fw-medium">Price (₹)</label>
        <input type="number" name="price" min="0" step="0.01" class="form-control @error('price') is-invalid @enderror"
               value="{{ old('price', $plan->price) }}" placeholder="Optional">
        @error('price')<div class="invalid-feedback">{{ $message }}</div>@enderror
    </div>
</div>
<div class="form-text mb-3">
    Staff = teachers + employees. Parents and admins are never counted.
    Leave a limit blank for unlimited, and validity blank for a plan that never expires.
</div>
{{-- Modules included in this plan --}}
@php $picked = old('modules', $plan->exists ? $plan->moduleKeys() : \App\Support\Modules::keys()); @endphp
<div class="mb-3">
    <div class="d-flex justify-content-between align-items-center mb-2">
        <label class="form-label fw-medium mb-0">Modules included</label>
        <span class="small">
            <a href="#" class="text-decoration-none" data-pick-all>All</a> ·
            <a href="#" class="text-decoration-none" data-pick-none>None</a>
        </span>
    </div>
    <div class="plan-module-picker">
        @foreach(\App\Support\Modules::ALL as $key => [$label, $icon])
            <label class="plan-module-option">
                <input type="checkbox" class="form-check-input" name="modules[]" value="{{ $key }}" {{ in_array($key, $picked, true) ? 'checked' : '' }}>
                <i class="bi {{ $icon }}"></i><span>{{ $label }}</span>
            </label>
        @endforeach
    </div>
    <div class="form-text">Dashboard, users, classes, sessions and promotion are always included.</div>
</div>

<div class="form-check mb-4">
    <input class="form-check-input" type="checkbox" name="is_default" value="1" id="isDefault"
           {{ old('is_default', $plan->is_default) ? 'checked' : '' }} {{ $plan->is_default ? 'disabled' : '' }}>
    <label class="form-check-label" for="isDefault">
        Default plan for newly registered institutes
        @if($plan->is_default)<span class="text-muted small">(this is the default - make another plan default to change it)</span>@endif
    </label>
</div>
