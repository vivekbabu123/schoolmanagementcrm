{{--
    Shared Camera Attendance Partial
    Required variables:
    - $markedToday   (bool)
    - $todayRecord   (SelfAttendance|null)
    - $markRoute     (string) — route name for POST mark
    - $thisMonth     (int)
    - $history       (Collection)
    - $role          (string) — 'student'|'teacher'|'employee'
--}}

@if($markedToday && $todayRecord)
{{-- ── ALREADY MARKED ───────────────────────────────────────────── --}}
<div class="att-marked-card">
    <div class="att-marked-check"><i class="bi bi-check-circle-fill"></i></div>
    <div>
        <div class="att-marked-title">Attendance Marked!</div>
        <div class="att-marked-sub">
            Today — {{ now()->format('l, d F Y') }}
            &bull; Check-in: <strong>{{ \Carbon\Carbon::parse($todayRecord->check_in_at)->format('h:i A') }}</strong>
        </div>
    </div>
    @if($todayRecord->selfie_path)
        <img src="{{ route($role.'.attendance.selfie_preview', $todayRecord) }}"
             class="att-today-selfie" alt="Today's selfie"
             onerror="this.style.display='none'">
    @endif
</div>
@else
{{-- ── CAMERA MARK UI ───────────────────────────────────────────── --}}
<div class="att-camera-card" id="attCard">

    {{-- Step 1: Start Camera --}}
    <div id="attStep1" class="att-step">
        <div class="att-camera-icon"><i class="bi bi-camera-fill"></i></div>
        <h5 class="att-step-title">Mark Your Attendance</h5>
        <p class="att-step-sub">{{ now()->format('l, d F Y') }}</p>
        <button type="button" class="att-btn-start" id="btnStartCamera" onclick="startCamera()">
            <i class="bi bi-camera me-2"></i>Open Camera
        </button>
        <p class="att-step-hint"><i class="bi bi-info-circle me-1"></i>Camera permission required to verify your identity</p>
    </div>

    {{-- Step 2: Live Camera --}}
    <div id="attStep2" class="att-step d-none">
        <div class="att-video-wrap">
            <video id="attVideo" autoplay playsinline muted class="att-video"></video>
            <div class="att-video-overlay">
                <div class="att-face-ring"></div>
            </div>
        </div>
        <p class="att-step-sub mt-3">Position your face inside the circle</p>
        <div class="d-flex gap-2 justify-content-center mt-3">
            <button type="button" class="att-btn-capture" onclick="capturePhoto()">
                <i class="bi bi-camera-fill me-2"></i>Capture Photo
            </button>
            <button type="button" class="att-btn-cancel" onclick="stopCamera()">
                <i class="bi bi-x-lg me-1"></i>Cancel
            </button>
        </div>
    </div>

    {{-- Step 3: Preview & Confirm --}}
    <div id="attStep3" class="att-step d-none">
        <canvas id="attCanvas" class="att-preview-canvas"></canvas>
        <p class="att-step-sub mt-3">Looking good? Submit your attendance.</p>
        <div class="d-flex gap-2 justify-content-center mt-2">
            <form id="attForm" method="POST" action="{{ route($markRoute) }}">
                @csrf
                <input type="hidden" name="selfie_data" id="selfieData">
                <button type="submit" class="att-btn-submit" id="btnSubmit">
                    <i class="bi bi-check-circle me-2"></i>Mark Present
                </button>
            </form>
            <button type="button" class="att-btn-retake" onclick="retakePhoto()">
                <i class="bi bi-arrow-clockwise me-1"></i>Retake
            </button>
        </div>
    </div>

    {{-- Error state --}}
    <div id="attError" class="att-step d-none">
        <div class="att-camera-icon att-error-icon"><i class="bi bi-camera-video-off-fill"></i></div>
        <p class="att-step-title">Camera Not Available</p>
        <p class="att-step-sub" id="attErrorMsg">Please allow camera access and try again.</p>
        <button type="button" class="att-btn-start" onclick="retryCamera()">
            <i class="bi bi-arrow-clockwise me-2"></i>Try Again
        </button>
    </div>
</div>
@endif

{{-- Monthly Summary --}}
<div class="row g-3 mt-2 mb-4">
    <div class="col-6 col-md-3">
        <div class="stat-chip">
            <div class="stat-chip-icon chip-icon-green"><i class="bi bi-check-circle-fill"></i></div>
            <div><div class="stat-chip-val">{{ $thisMonth }}</div><div class="stat-chip-lbl">{{ now()->format('M') }} Days</div></div>
        </div>
    </div>
    <div class="col-6 col-md-3">
        <div class="stat-chip">
            <div class="stat-chip-icon chip-icon-blue"><i class="bi bi-calendar-range"></i></div>
            <div><div class="stat-chip-val">{{ now()->daysInMonth }}</div><div class="stat-chip-lbl">Total Days</div></div>
        </div>
    </div>
    <div class="col-6 col-md-3">
        <div class="stat-chip">
            <div class="stat-chip-icon chip-icon-amber"><i class="bi bi-bar-chart-fill"></i></div>
            <div>
                <div class="stat-chip-val">{{ now()->daysInMonth > 0 ? round($thisMonth / now()->daysInMonth * 100) : 0 }}%</div>
                <div class="stat-chip-lbl">This Month</div>
            </div>
        </div>
    </div>
</div>

{{-- History --}}
@if($history->count())
<p class="notice-section-label mb-2"><i class="bi bi-clock-history me-1"></i>Recent Attendance</p>
<div class="tbl-panel">
    <div class="table-responsive">
        <table class="tbl-compact">
            <thead>
                <tr><th>Date</th><th>Day</th><th>Check-in</th><th>Status</th><th>Selfie</th></tr>
            </thead>
            <tbody>
                @foreach($history as $rec)
                <tr>
                    <td class="fw-medium">{{ $rec->date->format('d M Y') }}</td>
                    <td class="text-muted">{{ $rec->date->format('l') }}</td>
                    <td>{{ \Carbon\Carbon::parse($rec->check_in_at)->format('h:i A') }}</td>
                    <td><span class="badge-leave-approved"><i class="bi bi-check-circle-fill me-1"></i>Present</span></td>
                    <td>
                        @if($rec->selfie_path)
                        <button class="att-thumb-btn" data-url="{{ route($role.'.attendance.selfie_preview', $rec) }}"
                                onclick="showSelfie(this)">
                            <i class="bi bi-image me-1"></i>View
                        </button>
                        @else
                        <span class="text-muted">—</span>
                        @endif
                    </td>
                </tr>
                @endforeach
            </tbody>
        </table>
    </div>
</div>
@endif

{{-- Selfie lightbox --}}
<div class="att-lightbox d-none" id="selfieLightbox" onclick="this.classList.add('d-none')">
    <img id="lightboxImg" src="" alt="Selfie">
    <div class="att-lightbox-hint">Click anywhere to close</div>
</div>

@push('scripts')
<script>
let stream = null;
const video   = document.getElementById('attVideo');
const canvas  = document.getElementById('attCanvas');
const step1   = document.getElementById('attStep1');
const step2   = document.getElementById('attStep2');
const step3   = document.getElementById('attStep3');
const errDiv  = document.getElementById('attError');

function show(el)  { [step1,step2,step3,errDiv].forEach(e => e && e.classList.add('d-none')); el && el.classList.remove('d-none'); }

async function startCamera() {
    try {
        stream = await navigator.mediaDevices.getUserMedia({ video: { facingMode:'user', width:640, height:480 } });
        video.srcObject = stream;
        show(step2);
    } catch(e) {
        document.getElementById('attErrorMsg').textContent =
            e.name === 'NotAllowedError' ? 'Camera permission denied. Please allow access in browser settings.'
          : e.name === 'NotFoundError'   ? 'No camera found on this device.'
          : 'Could not access camera: ' + e.message;
        show(errDiv);
    }
}

function stopCamera() {
    if (stream) { stream.getTracks().forEach(t => t.stop()); stream = null; }
    if (video) video.srcObject = null;
    show(step1);
}

function capturePhoto() {
    if (!video || !canvas) return;
    canvas.width  = video.videoWidth  || 640;
    canvas.height = video.videoHeight || 480;
    const ctx = canvas.getContext('2d');
    ctx.save(); ctx.scale(-1,1); ctx.drawImage(video, -canvas.width, 0, canvas.width, canvas.height); ctx.restore();
    const dataUrl = canvas.toDataURL('image/jpeg', 0.82);
    document.getElementById('selfieData').value = dataUrl;
    stopCamera();
    show(step3);
}

function retakePhoto() {
    document.getElementById('selfieData').value = '';
    startCamera();
}

function retryCamera() { startCamera(); }

// Selfie preview in history
function showSelfie(btn) {
    const lb  = document.getElementById('selfieLightbox');
    const img = document.getElementById('lightboxImg');
    img.src = btn.dataset.url;
    lb.classList.remove('d-none');
}

// Prevent double-submit
document.getElementById('attForm') && document.getElementById('attForm').addEventListener('submit', function() {
    const btn = document.getElementById('btnSubmit');
    if(btn) { btn.disabled=true; btn.innerHTML='<i class="bi bi-hourglass-split me-2"></i>Submitting…'; }
});
</script>
@endpush
