{{--
    Shared Document Upload Offcanvas Panel
    Required: $storeRoute, $types (array of value=>label), $panelId
--}}
<div class="offcanvas offcanvas-end side-panel" tabindex="-1" id="{{ $panelId }}">
    <div class="side-panel-header">
        <h5 class="side-panel-title"><i class="bi bi-file-earmark-arrow-up me-2 text-army"></i>Upload Document</h5>
        <button type="button" class="btn-close" data-bs-dismiss="offcanvas"></button>
    </div>
    <div class="side-panel-body">
        <form action="{{ route($storeRoute) }}" method="POST" enctype="multipart/form-data">
            @csrf

            <div class="mb-3">
                <label class="mod-form-label">Document Title <span class="text-danger">*</span></label>
                <input type="text" name="title" class="mod-form-input"
                       placeholder="e.g. B.Ed Degree 2020" required>
            </div>

            <div class="mb-3">
                <label class="mod-form-label">Document Type <span class="text-danger">*</span></label>
                <select name="document_type" class="mod-form-select" required>
                    @foreach($types as $val => $lbl)
                        <option value="{{ $val }}">{{ $lbl }}</option>
                    @endforeach
                </select>
            </div>

            <div class="mb-3">
                <label class="mod-form-label">Description</label>
                <textarea name="description" class="mod-form-input" rows="3"
                          placeholder="e.g. Issued by XYZ University, valid up to…"></textarea>
            </div>

            <div class="mb-4">
                <label class="mod-form-label">File <span class="text-danger">*</span></label>
                <div class="import-zone" id="docDropZone">
                    <i class="bi bi-file-earmark-arrow-up fs-3 text-muted d-block mb-2"></i>
                    <p class="text-muted small mb-1">PDF, JPG, PNG, DOC — max 8MB</p>
                    <input type="file" id="docFile" name="file" class="d-none"
                           accept=".pdf,.jpg,.jpeg,.png,.doc,.docx" required>
                    <label for="docFile" class="btn-import doc-browse-label mt-1">
                        Browse Files
                    </label>
                    <div id="docFileName" class="mt-2 text-army fw-semibold tbl-sub-text"></div>
                </div>
            </div>

            <div class="d-grid">
                <button type="submit" class="mod-btn-primary">
                    <i class="bi bi-upload me-1"></i> Upload Document
                </button>
            </div>
        </form>
    </div>
</div>

@push('scripts')
<script>
(function() {
    const inp = document.getElementById('docFile');
    const lbl = document.getElementById('docFileName');
    if (inp) inp.addEventListener('change', () => { lbl.textContent = inp.files[0] ? inp.files[0].name : ''; });
})();
</script>
@endpush
