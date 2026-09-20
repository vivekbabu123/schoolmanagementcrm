<div class="notice-card {{ $notice->is_pinned ? 'notice-pinned' : '' }} {{ $notice->isExpired() ? 'notice-expired' : '' }}">
    <div class="notice-card-left">
        <div class="notice-type-bar notice-bar-{{ $notice->type }}"></div>
    </div>
    <div class="notice-card-body">
        <div class="notice-card-top">
            <span class="{{ $notice->typeBadgeClass() }}">
                <i class="bi {{ $notice->typeIcon() }} me-1"></i>{{ ucfirst($notice->type) }}
            </span>
            @if($notice->is_pinned)
                <span class="notice-pin-chip"><i class="bi bi-pin-angle-fill me-1"></i>Pinned</span>
            @endif
            @if($notice->isExpired())
                <span class="notice-expired-chip"><i class="bi bi-clock me-1"></i>Expired</span>
            @endif
            @if(!empty($notice->target_roles))
                @foreach($notice->target_roles as $role)
                    <span class="role-pill role-pill-{{ $role }}">{{ ucfirst($role) }}</span>
                @endforeach
            @else
                <span class="notice-all-chip">Everyone</span>
            @endif
        </div>

        <h6 class="notice-title">{{ $notice->title }}</h6>
        <p class="notice-content">{{ $notice->content }}</p>

        <div class="notice-card-footer">
            <span class="notice-meta">
                <i class="bi bi-person-circle me-1"></i>{{ $notice->creator->name ?? 'Admin' }}
                &bull; {{ $notice->created_at->diffForHumans() }}
                @if($notice->expires_at)
                    &bull; <i class="bi bi-calendar-x me-1"></i>Expires {{ $notice->expires_at->format('d M Y') }}
                @endif
            </span>
            <div class="d-flex gap-1">
                <form method="POST" action="{{ route('admin.notices.pin', $notice) }}">
                    @csrf
                    <button type="submit" class="notice-action-btn" title="{{ $notice->is_pinned ? 'Unpin' : 'Pin' }}">
                        <i class="bi bi-pin{{ $notice->is_pinned ? '-angle-fill' : '' }}"></i>
                    </button>
                </form>
                <form method="POST" action="{{ route('admin.notices.destroy', $notice) }}"
                      onsubmit="return confirm('Delete this notice?')">
                    @csrf @method('DELETE')
                    <button type="submit" class="notice-action-btn notice-action-danger" title="Delete">
                        <i class="bi bi-trash3"></i>
                    </button>
                </form>
            </div>
        </div>
    </div>
</div>
