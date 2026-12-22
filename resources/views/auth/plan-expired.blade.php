@extends('layouts.auth')
@section('title', 'Plan Expired')

@section('content')

<div class="auth-split">
    <div class="auth-right" style="flex:1">
        <div class="auth-form-wrap text-center">

            <div class="mx-auto mb-3 d-flex align-items-center justify-content-center"
                 style="width:72px;height:72px;border-radius:50%;background:#fef3c7;color:#b45309;font-size:2rem;">
                <i class="bi bi-hourglass-bottom"></i>
            </div>

            <div class="auth-form-header">
                <h3 class="auth-form-title">
                    @if($user->isAdmin()) Your plan has expired @else Account temporarily unavailable @endif
                </h3>
                <p class="auth-form-sub">
                    @if($user->isAdmin())
                        The <strong>{{ $institute->plan?->name ?? 'current' }}</strong> plan for
                        <strong>{{ $institute->name }}</strong> ended on
                        <strong>{{ $institute->plan_expires_at->format('d M Y') }}</strong>.
                        Renew it to continue using the dashboard. Your data is safe and nothing has been deleted.
                    @else
                        <strong>{{ $institute->name }}</strong>'s account is paused right now.
                        Please contact your school office. Your data is safe.
                    @endif
                </p>
            </div>

            @if($user->isAdmin() && ($support['phone'] || $support['email']))
                <div class="auth-alert auth-alert-success text-start">
                    <div class="fw-semibold mb-1"><i class="bi bi-headset me-2"></i>Renew your plan</div>
                    @if($support['phone'])
                        <div><i class="bi bi-telephone me-2"></i><a href="tel:{{ $support['phone'] }}">{{ $support['phone'] }}</a></div>
                    @endif
                    @if($support['email'])
                        <div><i class="bi bi-envelope me-2"></i><a href="mailto:{{ $support['email'] }}">{{ $support['email'] }}</a></div>
                    @endif
                </div>
            @elseif($user->isAdmin())
                <p class="auth-form-sub">Please contact the platform administrator to renew your plan.</p>
            @endif

            <form method="POST" action="{{ route('logout') }}" class="mt-3">
                @csrf
                <button type="submit" class="auth-btn-secondary">
                    <i class="bi bi-box-arrow-right me-2"></i>Sign out
                </button>
            </form>
        </div>
    </div>
</div>

@endsection
