{{-- One-click setup: tick the usual classes, pick sections, create them all --}}
@php
    $template = \App\Support\ClassTemplates::for($institute->type);
    $have     = $classes->pluck('name')->map(fn ($n) => mb_strtolower($n));
@endphp
<form action="{{ route('admin.classes.bulk') }}" method="POST" class="bulk-classes">
    @csrf
    <div class="d-flex justify-content-between align-items-center mb-2">
        <label class="form-label fw-semibold mb-0">Classes</label>
        <span class="small">
            <a href="#" data-bulk-all>All</a> · <a href="#" data-bulk-none>None</a>
        </span>
    </div>
    <div class="bulk-chips mb-3">
        @foreach($template as $name)
            @php $exists = $have->contains(mb_strtolower($name)); @endphp
            <input type="checkbox" class="btn-check" name="classes[]" value="{{ $name }}" id="bulk_{{ $idPrefix }}_{{ $loop->index }}"
                   @checked(! $exists) @disabled($exists)>
            <label for="bulk_{{ $idPrefix }}_{{ $loop->index }}" class="bulk-chip {{ $exists ? 'is-existing' : '' }}"
                   title="{{ $exists ? 'Already created' : '' }}">
                @if($exists)<i class="bi bi-check2 me-1"></i>@endif{{ \App\Support\ClassTemplates::label($name) }}
            </label>
        @endforeach
    </div>

    <label class="form-label fw-semibold">Sections in each class</label>
    <div class="bulk-seg mb-1">
        @foreach(['' => 'No sections', 'A' => 'A', 'A,B' => 'A, B', 'A,B,C' => 'A, B, C', 'A,B,C,D' => 'A – D'] as $value => $label)
            <input type="radio" class="btn-check" name="sections" value="{{ $value }}" id="sec_{{ $idPrefix }}_{{ $loop->index }}" @checked($value === 'A')>
            <label for="sec_{{ $idPrefix }}_{{ $loop->index }}">{{ $label }}</label>
        @endforeach
    </div>
    <div class="form-text mb-3">You can add, rename or remove sections of any class later.</div>

    <button type="submit" class="btn btn-primary w-100">
        <i class="bi bi-lightning-charge me-1"></i>Create selected classes
    </button>
</form>
