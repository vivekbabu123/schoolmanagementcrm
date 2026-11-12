{{-- Late-fine inputs, shared by the create form and the settings form. Optional $fee. --}}
@php $f = $fee ?? null; @endphp
<div class="row g-2 mb-2">
    <div class="col-6">
        <label class="mod-form-label">Late Fine</label>
        <select name="late_fine_type" class="mod-form-select">
            @foreach(['none' => 'No fine', 'per_day' => '₹ per day', 'fixed' => '₹ once (fixed)'] as $val => $lbl)
                <option value="{{ $val }}" @selected(old('late_fine_type', $f?->late_fine_type ?? 'none') === $val)>{{ $lbl }}</option>
            @endforeach
        </select>
    </div>
    <div class="col-6">
        <label class="mod-form-label">Fine Amount (₹)</label>
        <input type="number" name="late_fine_amount" class="mod-form-input" min="0" step="0.01"
               value="{{ old('late_fine_amount', $f && $f->late_fine_type !== 'none' ? (float) $f->late_fine_amount : '') }}" placeholder="e.g. 10">
    </div>
    <div class="col-6">
        <label class="mod-form-label">Grace Days</label>
        <input type="number" name="late_fine_grace_days" class="mod-form-input" min="0" max="365"
               value="{{ old('late_fine_grace_days', $f?->late_fine_grace_days ?? 0) }}">
    </div>
    <div class="col-6">
        <label class="mod-form-label">Max Fine (₹)</label>
        <input type="number" name="late_fine_max" class="mod-form-input" min="0" step="0.01"
               value="{{ old('late_fine_max', $f?->late_fine_max !== null ? (float) $f->late_fine_max : '') }}" placeholder="No limit">
    </div>
</div>
<div class="form-text mb-3">Fine starts after the due date plus grace days, and stops once the bill is fully paid.</div>
