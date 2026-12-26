{{--
    One day of the homework diary.
    $date      'Y-m-d'
    $items     Homework collection for that day
    $showClass show the class/section chip (staff views)
    $showTeacher show who gave it (student/parent views)
    $manage    'teacher' | 'admin' | null - adds edit/delete for entries the user may change
--}}
@php
    $day   = \Carbon\Carbon::parse($date);
    $label = $day->isToday() ? 'Today' : ($day->isYesterday() ? 'Yesterday' : ($day->isTomorrow() ? 'Tomorrow' : $day->format('l')));
    $manage = $manage ?? null;
@endphp
<div class="hw-day">
    <div class="hw-day-head">
        <b class="{{ $day->isToday() ? 'hw-today' : '' }}">{{ $label }}</b>
        <span>{{ $day->format('d M Y') }}</span>
        <span>&middot; {{ $items->count() }} {{ Str::plural(($showClass ?? false) ? 'entry' : 'subject', $items->count()) }}</span>
    </div>
    <div class="hw-list">
        @foreach($items as $hw)
            <div class="hw-item tone-{{ $hw->subjectTone() }}">
                <div class="hw-icon">{{ strtoupper(mb_substr($hw->subject, 0, 1)) }}</div>
                <div class="hw-body">
                    <div class="hw-top">
                        <span class="hw-subject">{{ $hw->subject }}</span>
                        @if($showClass ?? false)
                            <span class="hw-chip"><i class="bi bi-people"></i>{{ $hw->classLabel() }}</span>
                        @endif
                        @if($due = $hw->dueLabel())
                            <span class="hw-chip {{ $hw->due_date->isPast() && ! $hw->due_date->isToday() ? '' : 'hw-chip-due' }}">
                                <i class="bi bi-alarm"></i>{{ $due }}
                            </span>
                        @endif
                    </div>
                    <div class="hw-title">{{ $hw->title }}</div>
                    @if($hw->description)
                        <div class="hw-desc">{{ $hw->description }}</div>
                    @endif
                    <div class="hw-meta">
                        @if($showTeacher ?? false)
                            <span><i class="bi bi-person me-1"></i>{{ $hw->teacher?->name ?? 'School' }}</span>
                        @endif
                        @if($hw->attachment_path)
                            <a href="{{ route('homework.attachment', $hw) }}" target="_blank" rel="noopener" class="hw-attach">
                                @if($hw->attachmentIsImage())
                                    <img src="{{ route('homework.attachment', $hw) }}" alt="" loading="lazy">View photo
                                @else
                                    <i class="bi bi-file-earmark-pdf"></i>{{ Str::limit($hw->attachment_name ?? 'Attachment', 30) }}
                                @endif
                            </a>
                        @endif
                    </div>
                </div>
                @if($manage && $hw->editableBy(auth()->user()))
                    @php
                        $editData = [
                            'action' => route($manage.'.homework.update', $hw),
                            'edu_class_id' => $hw->edu_class_id, 'section_id' => $hw->section_id,
                            'subject' => $hw->subject, 'title' => $hw->title, 'description' => $hw->description,
                            'assigned_on' => $hw->assigned_on->toDateString(), 'due_date' => $hw->due_date?->toDateString(),
                            'attachment' => $hw->attachment_name,
                        ];
                    @endphp
                    <div class="hw-actions">
                        <button type="button" class="btn btn-sm btn-light border" title="Edit" data-hw-edit="{{ json_encode($editData) }}">
                            <i class="bi bi-pencil"></i>
                        </button>
                        <form method="POST" action="{{ route($manage.'.homework.destroy', $hw) }}" onsubmit="return confirm('Remove this homework? Students and parents will no longer see it.')">
                            @csrf @method('DELETE')
                            <button type="submit" class="btn btn-sm btn-light border text-danger" title="Remove"><i class="bi bi-trash"></i></button>
                        </form>
                    </div>
                @endif
            </div>
        @endforeach
    </div>
</div>
