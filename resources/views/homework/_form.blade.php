{{--
    Give / edit homework drawer, shared by teacher and admin.
    $manage   'teacher' | 'admin'
    $classes  classes with their sections
    $subjects suggested subject names
--}}
@php
    $defaultSubject = auth()->user()->subject;
    $sectionsByClass = $classes->mapWithKeys(fn ($c) => [$c->id => $c->sections->map(fn ($s) => ['id' => $s->id, 'name' => $s->name])->values()]);
    $editing = old('_hw_action');
@endphp
<div class="offcanvas offcanvas-end people-drawer" tabindex="-1" id="homeworkPanel" aria-labelledby="homeworkPanelTitle">
    <form method="POST" enctype="multipart/form-data" id="homeworkForm"
          action="{{ $editing ?: route($manage.'.homework.store') }}"
          data-store-action="{{ route($manage.'.homework.store') }}" class="d-flex flex-column h-100">
        @csrf
        <input type="hidden" name="_method" value="{{ $editing ? 'PUT' : 'POST' }}" id="hwMethod">
        <input type="hidden" name="_hw_action" value="{{ $editing }}" id="hwActionField">

        <div class="people-drawer-head d-flex align-items-center justify-content-between">
            <div>
                <h5 class="mb-0 fw-bold" id="homeworkPanelTitle">{{ $editing ? 'Edit homework' : 'Give homework' }}</h5>
                <small class="text-muted">Students and parents see it as soon as you save.</small>
            </div>
            <button type="button" class="btn-close" data-bs-dismiss="offcanvas" aria-label="Close"></button>
        </div>

        <div class="people-drawer-body">
            @if($errors->any())
                <div class="alert alert-danger py-2 small">{{ $errors->first() }}</div>
            @endif

            @if($classes->isEmpty())
                <div class="alert alert-warning small mb-0">No classes yet. The admin has to create classes first.</div>
            @else
                <div class="row g-2 mb-3">
                    <div class="col-7">
                        <label class="form-label fw-semibold">Class <span class="text-danger">*</span></label>
                        <select name="edu_class_id" id="hwClass" class="form-select" required>
                            <option value="">Choose class</option>
                            @foreach($classes as $c)
                                <option value="{{ $c->id }}" @selected((int) old('edu_class_id') === $c->id)>{{ $c->name }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div class="col-5">
                        <label class="form-label fw-semibold">Section</label>
                        <select name="section_id" id="hwSection" class="form-select" data-old="{{ old('section_id') }}">
                            <option value="">All sections</option>
                        </select>
                    </div>
                </div>

                <div class="mb-3">
                    <label class="form-label fw-semibold">Subject <span class="text-danger">*</span></label>
                    <input type="text" name="subject" id="hwSubject" class="form-control" list="hwSubjects" required maxlength="100"
                           value="{{ old('subject', $defaultSubject) }}" placeholder="e.g. Mathematics">
                    <datalist id="hwSubjects">
                        @foreach($subjects as $s)<option value="{{ $s }}">@endforeach
                    </datalist>
                </div>

                <div class="mb-3">
                    <label class="form-label fw-semibold">Homework <span class="text-danger">*</span></label>
                    <input type="text" name="title" id="hwTitle" class="form-control" required maxlength="200"
                           value="{{ old('title') }}" placeholder="e.g. Exercise 5.2, questions 1 to 10">
                </div>

                <div class="mb-3">
                    <label class="form-label fw-semibold">Details <span class="text-muted fw-normal">(optional)</span></label>
                    <textarea name="description" id="hwDescription" class="form-control" rows="3" maxlength="3000"
                              placeholder="Page numbers, what to bring, how to submit...">{{ old('description') }}</textarea>
                </div>

                <div class="row g-2 mb-3">
                    <div class="col-6">
                        <label class="form-label fw-semibold">Date <span class="text-danger">*</span></label>
                        <input type="date" name="assigned_on" id="hwAssigned" class="form-control" required
                               value="{{ old('assigned_on', today()->toDateString()) }}">
                    </div>
                    <div class="col-6">
                        <label class="form-label fw-semibold">Submit by</label>
                        <input type="date" name="due_date" id="hwDue" class="form-control"
                               value="{{ old('due_date', today()->addDay()->toDateString()) }}">
                    </div>
                </div>

                <div class="mb-1">
                    <label class="form-label fw-semibold">Photo or PDF <span class="text-muted fw-normal">(optional)</span></label>
                    <input type="file" name="attachment" class="form-control" accept="image/jpeg,image/png,image/webp,application/pdf">
                    <div class="form-text">A photo of the book page or worksheet. Up to 5 MB.</div>
                    <div class="form-check mt-2 d-none" id="hwRemoveWrap">
                        <input class="form-check-input" type="checkbox" name="remove_attachment" value="1" id="hwRemove">
                        <label class="form-check-label small" for="hwRemove">Remove the current attachment (<span id="hwCurrentFile"></span>)</label>
                    </div>
                </div>
            @endif
        </div>

        <div class="people-drawer-foot d-flex gap-2">
            <button type="button" class="btn btn-light border" data-bs-dismiss="offcanvas">Cancel</button>
            <button type="submit" class="btn btn-primary flex-grow-1" @disabled($classes->isEmpty())>
                <i class="bi bi-check-lg me-1"></i><span id="hwSubmitLabel">{{ $editing ? 'Save changes' : 'Give homework' }}</span>
            </button>
        </div>
    </form>
</div>

@push('scripts')
<script>
(function () {
    const sections = @json($sectionsByClass);
    const form = document.getElementById('homeworkForm');
    if (!form) return;
    const panel = document.getElementById('homeworkPanel');
    const cls = document.getElementById('hwClass');
    const sec = document.getElementById('hwSection');
    const $ = id => document.getElementById(id);

    function fillSections(selected) {
        if (!sec) return;
        const list = sections[cls.value] || [];
        sec.innerHTML = '<option value="">All sections</option>' +
            list.map(s => `<option value="${s.id}">${s.name}</option>`).join('');
        sec.value = selected ? String(selected) : '';
        sec.disabled = list.length === 0;
    }
    cls && cls.addEventListener('change', () => fillSections(''));
    cls && fillSections(sec.dataset.old);

    // Fresh "Give homework" each time the add button opens the drawer.
    document.querySelectorAll('[data-hw-add]').forEach(btn => btn.addEventListener('click', () => {
        form.action = form.dataset.storeAction;
        $('hwMethod').value = 'POST';
        $('hwActionField').value = '';
        $('homeworkPanelTitle').textContent = 'Give homework';
        $('hwSubmitLabel').textContent = 'Give homework';
        $('hwRemoveWrap').classList.add('d-none');
        ['hwTitle', 'hwDescription'].forEach(id => $(id) && ($(id).value = ''));
    }));

    // Edit: the same drawer, filled with the entry.
    document.querySelectorAll('[data-hw-edit]').forEach(btn => btn.addEventListener('click', () => {
        const d = JSON.parse(btn.dataset.hwEdit);
        form.action = d.action;
        $('hwMethod').value = 'PUT';
        $('hwActionField').value = d.action;
        $('homeworkPanelTitle').textContent = 'Edit homework';
        $('hwSubmitLabel').textContent = 'Save changes';
        cls.value = d.edu_class_id; fillSections(d.section_id);
        $('hwSubject').value = d.subject || '';
        $('hwTitle').value = d.title || '';
        $('hwDescription').value = d.description || '';
        $('hwAssigned').value = d.assigned_on || '';
        $('hwDue').value = d.due_date || '';
        $('hwRemove').checked = false;
        $('hwRemoveWrap').classList.toggle('d-none', !d.attachment);
        $('hwCurrentFile').textContent = d.attachment || '';
        bootstrap.Offcanvas.getOrCreateInstance(panel).show();
    }));

    // Re-open the drawer after a validation error.
    @if($errors->any())
        document.addEventListener('DOMContentLoaded', () => bootstrap.Offcanvas.getOrCreateInstance(panel).show());
    @endif
})();
</script>
@endpush
