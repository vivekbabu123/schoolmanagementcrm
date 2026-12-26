{{-- Dashboard card: today's homework for one student. $items, $link, $title --}}
<div class="dash-chart-card h-100">
    <div class="dash-chart-head">
        <span class="dash-chart-title"><i class="bi bi-journal-check me-2 text-army"></i>{{ $title ?? "Today's Homework" }}</span>
        <a href="{{ $link }}" class="dash-list-link">Diary</a>
    </div>
    <div class="dash-list-body">
        @forelse($items as $hw)
            <div class="dash-list-row tone-{{ $hw->subjectTone() }}">
                <span class="hw-icon" style="width:34px;height:34px;font-size:.85rem">{{ strtoupper(mb_substr($hw->subject, 0, 1)) }}</span>
                <div class="flex-1 overflow-hidden">
                    <div class="tbl-name text-truncate">{{ $hw->subject }}: {{ $hw->title }}</div>
                    <div class="tbl-sub-text">
                        {{ $hw->dueLabel() ?? 'Given '.$hw->assigned_on->format('d M') }}
                        @if($hw->attachment_path) &middot; <i class="bi bi-paperclip"></i> attachment @endif
                    </div>
                </div>
            </div>
        @empty
            <div class="dash-empty-inline">No homework for today.</div>
        @endforelse
    </div>
</div>
