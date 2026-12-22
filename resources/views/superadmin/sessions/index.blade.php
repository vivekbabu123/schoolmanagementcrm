@extends('layouts.app')

@section('title', 'Live sessions')
@section('page_title', 'Live sessions')

@section('content')

    <div class="d-flex flex-wrap justify-content-between align-items-start gap-3 mb-4">
        <div>
            <h1 class="dash-title mb-1">Live sessions</h1>
            <p class="dash-subtitle mb-0">
                @if($institute)
                    Every logged-in device of <strong>{{ $institute->name }}</strong>.
                    <a href="{{ route('superadmin.sessions.index') }}" class="ms-1">Show all institutes</a>
                @else
                    Every logged-in device across all institutes.
                @endif
            </p>
        </div>
        <div class="d-flex gap-2">
            @if($institute && $devices->total())
                <form method="POST" action="{{ route('superadmin.institutes.logout-all', $institute) }}"
                      onsubmit="return confirm('Log out every user of {{ addslashes($institute->name) }} from every device?')">
                    @csrf
                    <button type="submit" class="btn btn-outline-danger"><i class="bi bi-box-arrow-right me-1"></i>Log out everyone</button>
                </form>
            @endif
            <a href="{{ request()->fullUrl() }}" class="btn btn-light border"><i class="bi bi-arrow-clockwise me-1"></i>Refresh</a>
        </div>
    </div>

    @if(session('success'))
        <div class="alert alert-success alert-dismissible fade show border-0 rounded-3 mb-4" role="alert">
            <i class="bi bi-check-circle-fill me-2"></i>{{ session('success') }}
            <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
        </div>
    @endif

    <div class="card border-0 shadow-sm rounded-4">
        <div class="table-responsive">
            <table class="table-modern list-table w-100">
                <thead>
                    <tr>
                        <th class="ps-4">User</th>
                        <th>Institute</th>
                        <th>Device</th>
                        <th>IP address</th>
                        <th>Logged in</th>
                        <th>Last active</th>
                        <th class="pe-4"></th>
                    </tr>
                </thead>
                <tbody>
                    @forelse($devices as $device)
                        @php $u = $device->user; @endphp
                        <tr>
                            <td class="ps-4 nowrap">
                                <div class="list-name">{{ $u->name }}</div>
                                <div class="list-sub">{{ $u->role->label() }}@if($u->username) · {{ $u->username }}@endif</div>
                            </td>
                            <td class="nowrap">
                                @if($u->institute)
                                    <a href="{{ route('superadmin.institutes.show', $u->institute) }}" class="text-reset text-decoration-none">{{ $u->institute->name }}</a>
                                    <span class="text-muted small">· {{ $u->institute->receiptPrefix() }}</span>
                                @else
                                    <span class="text-muted">—</span>
                                @endif
                            </td>
                            <td class="nowrap"><i class="bi {{ $device->icon() }} text-muted me-1"></i>{{ $device->label() }}</td>
                            <td class="nowrap font-monospace small">{{ $device->ip_address ?? '—' }}</td>
                            <td class="nowrap">{{ $device->logged_in_at->format('j M, g:i a') }}</td>
                            <td class="nowrap">
                                @if($device->last_seen_at->gt(now()->subMinutes(2)))
                                    <span class="online-pill is-on">Now</span>
                                @else
                                    <span class="text-muted">{{ $device->last_seen_at->diffForHumans() }}</span>
                                @endif
                            </td>
                            <td class="text-end pe-4">
                                <form method="POST" action="{{ route('superadmin.sessions.destroy', $device) }}"
                                      onsubmit="return confirm('Log {{ addslashes($u->name) }} out of {{ $device->label() }}?')">
                                    @csrf @method('DELETE')
                                    <button type="submit" class="btn btn-link btn-sm text-danger text-decoration-none p-0 nowrap">
                                        <i class="bi bi-box-arrow-right me-1"></i>Log out
                                    </button>
                                </form>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="7" class="text-center text-muted py-5">
                                <i class="bi bi-display d-block fs-2 mb-2 text-secondary"></i>
                                No one is logged in right now.
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        @if($devices->hasPages())
            <div class="list-footer">
                <span class="text-muted small">{{ $devices->firstItem() }}–{{ $devices->lastItem() }} of {{ $devices->total() }}</span>
                {{ $devices->links('pagination::simple-bootstrap-5') }}
            </div>
        @endif
    </div>

@endsection
