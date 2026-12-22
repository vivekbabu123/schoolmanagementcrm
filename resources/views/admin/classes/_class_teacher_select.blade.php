{{-- Class-teacher picker that saves on change. Expects $class, $teachers, $section (or null), $current. --}}
@if($teachers->isEmpty())
    <a href="{{ route('admin.users.index', ['role' => 'teacher', 'add' => 1]) }}" class="small">Add a teacher first</a>
@else
    <form action="{{ route('admin.classes.class-teacher', $class) }}" method="POST" class="m-0">
        @csrf @method('PATCH')
        @if($section)<input type="hidden" name="section_id" value="{{ $section->id }}">@endif
        <select name="teacher_id" class="form-select form-select-sm" style="min-width:170px" onchange="this.form.submit()"
                aria-label="Class teacher{{ $section ? ' for section '.$section->name : '' }}">
            <option value="">— Not assigned —</option>
            @foreach($teachers as $t)
                <option value="{{ $t->id }}" @selected((int) $current === $t->id)>{{ $t->name }}</option>
            @endforeach
        </select>
    </form>
@endif
