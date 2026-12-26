@extends('layouts.auth')
@section('title', 'Admission Enquiry — '.$school->name)

@section('content')
@php
    $field = fn ($name, $label, $icon, $type = 'text', $extra = '') => compact('name', 'label', 'icon', 'type', 'extra');
@endphp
<div class="auth-split">
    <div class="auth-left d-none d-lg-flex">
        <div class="auth-left-inner">
            <div class="auth-brand">
                @if($school->logoUrl())
                    <img src="{{ $school->logoUrl() }}" alt="" style="width:44px;height:44px;object-fit:contain;background:#fff;border-radius:10px;padding:3px">
                @else
                    <div class="auth-brand-icon"><i class="bi bi-building"></i></div>
                @endif
                <span class="auth-brand-name">{{ $school->name }}</span>
            </div>
            <div class="auth-left-headline">
                <h2>Admissions <span class="auth-highlight">open.</span></h2>
                <p>{{ $school->tagline ?: 'Leave your details and the school office will call you back.' }}</p>
            </div>
            <div class="auth-features">
                @if($school->fullAddress())
                <div class="auth-feature-item">
                    <div class="auth-feature-icon"><i class="bi bi-geo-alt-fill"></i></div>
                    <div><div class="auth-feature-title">Visit us</div><div class="auth-feature-sub">{{ $school->fullAddress() }}</div></div>
                </div>
                @endif
                @if($school->phone)
                <div class="auth-feature-item">
                    <div class="auth-feature-icon"><i class="bi bi-telephone-fill"></i></div>
                    <div><div class="auth-feature-title">Call the office</div><div class="auth-feature-sub">{{ $school->phone }}{{ $school->alt_phone ? ' / '.$school->alt_phone : '' }}</div></div>
                </div>
                @endif
                @if($classes->isNotEmpty())
                <div class="auth-feature-item">
                    <div class="auth-feature-icon"><i class="bi bi-mortarboard-fill"></i></div>
                    <div><div class="auth-feature-title">Classes</div><div class="auth-feature-sub">{{ $classes->first() }} to {{ $classes->last() }}</div></div>
                </div>
                @endif
            </div>
        </div>
    </div>

    <div class="auth-right">
        <div class="auth-form-wrap">
            <div class="auth-brand auth-brand-mobile d-flex d-lg-none">
                <div class="auth-brand-icon"><i class="bi bi-building"></i></div>
                <span class="auth-brand-name-dark">{{ $school->name }}</span>
            </div>
            <div class="auth-form-header">
                <h3 class="auth-form-title">Admission enquiry</h3>
                <p class="auth-form-sub">{{ $school->name }} will call you back.</p>
            </div>

            @if($errors->any())
                <div class="auth-alert auth-alert-danger"><i class="bi bi-exclamation-circle-fill me-2"></i>{{ $errors->first() }}</div>
            @endif

            @if(session('success'))
                <div class="auth-alert auth-alert-success"><i class="bi bi-check-circle-fill me-2"></i>{{ session('success') }}</div>
            @else
            <form method="POST" action="{{ route('enquiry-form.store', $school) }}">
                @csrf
                <input type="text" name="website" value="" tabindex="-1" autocomplete="off" style="position:absolute;left:-9999px" aria-hidden="true">
                @foreach([
                    $field('student_name', "Child's name", 'bi-person', 'text', 'required maxlength=100'),
                    $field('parent_name', "Parent's name", 'bi-people', 'text', 'required maxlength=100'),
                    $field('phone', 'Mobile number', 'bi-telephone', 'tel', 'required maxlength=20 inputmode=numeric'),
                ] as $f)
                    <div class="auth-field">
                        <label class="auth-label">{{ $f['label'] }}</label>
                        <div class="auth-input-wrap">
                            <i class="bi {{ $f['icon'] }} auth-input-icon"></i>
                            <input type="{{ $f['type'] }}" name="{{ $f['name'] }}" class="auth-input" value="{{ old($f['name']) }}" {!! $f['extra'] !!}>
                        </div>
                    </div>
                @endforeach
                <div class="auth-field">
                    <label class="auth-label">Admission for class</label>
                    <div class="auth-input-wrap">
                        <i class="bi bi-mortarboard auth-input-icon"></i>
                        <select name="class_wanted" class="auth-input">
                            <option value="">Select class</option>
                            @foreach($classes as $c)<option @selected(old('class_wanted') === $c)>{{ $c }}</option>@endforeach
                        </select>
                    </div>
                </div>
                <div class="auth-field">
                    <label class="auth-label">Question (optional)</label>
                    <textarea name="message" rows="2" maxlength="500" class="auth-input" style="padding-left: 14px; height: auto">{{ old('message') }}</textarea>
                </div>
                <button type="submit" class="auth-btn-primary"><i class="bi bi-send me-2"></i>Send enquiry</button>
            </form>
            @endif
            <p class="text-center small text-muted mt-4 mb-0">Powered by {{ config('app.brand') }}</p>
        </div>
    </div>
</div>
@endsection
