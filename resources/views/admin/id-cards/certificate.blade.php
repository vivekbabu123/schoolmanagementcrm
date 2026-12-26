<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>{{ $title }} — {{ $student->name }}</title>
    <style>
        @page { size: A4; margin: 0; }
        * { box-sizing: border-box; -webkit-print-color-adjust: exact; print-color-adjust: exact; }
        body { margin: 0; background: #eef2f7; font-family: Georgia, "Times New Roman", serif; color: #0f172a; }
        .toolbar { max-width: 210mm; margin: 14px auto; display: flex; gap: 8px; flex-wrap: wrap; align-items: end; font-family: "Segoe UI", Arial, sans-serif; font-size: 13px; padding: 0 10px; }
        .toolbar label { display: flex; flex-direction: column; gap: 3px; color: #475569; }
        .toolbar input { padding: 6px 8px; border: 1px solid #cbd5e1; border-radius: 6px; font-size: 13px; }
        .toolbar button { padding: 8px 16px; border-radius: 8px; border: 0; background: #2563eb; color: #fff; font-weight: 600; cursor: pointer; }
        .toolbar a { padding: 7px 12px; border-radius: 8px; border: 1px solid #cbd5e1; color: #0f172a; text-decoration: none; background: #fff; }
        .page { width: 210mm; min-height: 297mm; margin: 0 auto 20px; background: #fff; padding: 14mm 18mm; position: relative; box-shadow: 0 2px 10px rgba(0,0,0,.12); }
        .frame { position: absolute; inset: 7mm; border: 1.2mm double #2563eb; pointer-events: none; }
        .head { display: flex; align-items: center; gap: 5mm; border-bottom: .6mm solid #2563eb; padding-bottom: 4mm; }
        .head img { width: 22mm; height: 22mm; object-fit: contain; }
        .head h1 { margin: 0; font-size: 8mm; color: #1d4ed8; letter-spacing: .3mm; text-transform: uppercase; }
        .head p { margin: 1mm 0 0; font-size: 3.4mm; color: #334155; font-family: "Segoe UI", Arial, sans-serif; }
        .meta { display: flex; justify-content: space-between; margin: 5mm 0 0; font-size: 3.6mm; font-family: "Segoe UI", Arial, sans-serif; }
        h2 { text-align: center; margin: 12mm 0 10mm; font-size: 7mm; letter-spacing: .6mm; text-transform: uppercase; }
        h2 span { border-bottom: .5mm solid #f59e0b; padding-bottom: 1mm; }
        .body { font-size: 4.6mm; line-height: 2.1; text-align: justify; }
        .body b { border-bottom: .2mm dotted #64748b; padding: 0 1mm; }
        table.tc { width: 100%; border-collapse: collapse; font-size: 4mm; line-height: 1.5; }
        table.tc td { padding: 2.2mm 2mm; border-bottom: .2mm solid #e2e8f0; vertical-align: top; }
        table.tc td:first-child { width: 6mm; color: #64748b; } table.tc td:nth-child(2) { width: 78mm; color: #334155; }
        table.tc td:last-child { font-weight: 700; }
        .sign { display: flex; justify-content: space-between; margin-top: 30mm; font-family: "Segoe UI", Arial, sans-serif; font-size: 3.8mm; }
        .sign div { text-align: center; min-width: 45mm; border-top: .3mm solid #475569; padding-top: 1.5mm; }
        @media print { body { background: #fff; } .toolbar { display: none; } .page { margin: 0; box-shadow: none; } }
    </style>
</head>
<body>
@php
    $he      = $student->gender === 'female' ? 'she' : ($student->gender === 'male' ? 'he' : 'he/she');
    $His     = $student->gender === 'female' ? 'Her' : ($student->gender === 'male' ? 'His' : 'His/Her');
    $child   = $student->gender === 'female' ? 'daughter' : ($student->gender === 'male' ? 'son' : 'son/daughter');
    $class   = trim(($student->eduClass?->name ?? '').' '.($student->section?->name ? '('.$student->section->name.')' : ''));
    $parent  = $student->father_name ?: $student->guardian?->name;
    $sess    = $session?->label ?? now()->format('Y');
    $leaving = $leaving ? \Carbon\Carbon::parse($leaving) : now();
@endphp
<form class="toolbar" method="GET">
    <input type="hidden" name="type" value="{{ $type }}">
    @foreach(\App\Http\Controllers\Admin\IdCardController::CERTIFICATES as $k => $l)
        <a href="{{ route('admin.certificates.show', [$student, 'type' => $k]) }}" @if($k === $type) style="border-color:#2563eb;color:#2563eb;font-weight:600" @endif>{{ $l }}</a>
    @endforeach
    @if($type === 'transfer')
        <label>Leaving date <input type="date" name="leaving" value="{{ $leaving->toDateString() }}"></label>
        <label>Reason <input type="text" name="reason" value="{{ $reason }}" placeholder="Parent's request" maxlength="120"></label>
    @endif
    @if($type !== 'bonafide')
        <label>Conduct <input type="text" name="conduct" value="{{ $conduct }}" maxlength="40"></label>
    @endif
    @if($type !== 'bonafide')<button type="submit" style="background:#475569">Update</button>@endif
    <button type="button" onclick="window.print()">Print</button>
</form>

<div class="page">
    <div class="frame"></div>
    <div class="head">
        @if($school->logoUrl())<img src="{{ $school->logoUrl() }}" alt="">@endif
        <div>
            <h1>{{ $school->name }}</h1>
            @if($school->tagline)<p><i>{{ $school->tagline }}</i></p>@endif
            <p>{{ $school->fullAddress() }}</p>
            <p>{{ collect([$school->phone ? 'Ph: '.$school->phone : null, $school->email, $school->website])->filter()->implode(' · ') }}</p>
        </div>
    </div>
    <div class="meta">
        <span>Certificate no: <b>{{ $number }}</b></span>
        <span>Date: <b>{{ now()->format('d-m-Y') }}</b></span>
    </div>

    <h2><span>{{ $title }}</span></h2>

    @if($type === 'bonafide')
        <div class="body">
            This is to certify that <b>{{ $student->name }}</b>, {{ $child }} of <b>{{ $parent ?: '—' }}</b>,
            is a bonafide student of this school, studying in <b>{{ $class ?: '—' }}</b> during the academic session <b>{{ $sess }}</b>.
            {{ $His }} admission number is <b>{{ $student->admission_no ?: $student->username }}</b>@if($student->date_of_birth)
            and date of birth as per school records is <b>{{ $student->date_of_birth->format('d-m-Y') }}</b>@endif.
            <br><br>This certificate is issued on request for whatever purpose it may be required.
        </div>
    @elseif($type === 'character')
        <div class="body">
            This is to certify that <b>{{ $student->name }}</b>, {{ $child }} of <b>{{ $parent ?: '—' }}</b>,
            has been a student of this school (admission no. <b>{{ $student->admission_no ?: $student->username }}</b>) and is
            presently in <b>{{ $class ?: '—' }}</b>. During {{ strtolower($His) }} stay in the school, {{ $he }} has borne a
            <b>{{ $conduct ?: 'Good' }}</b> moral character and {{ strtolower($His) }} conduct has been satisfactory.
            <br><br>We wish {{ $he === 'she' ? 'her' : ($he === 'he' ? 'him' : 'him/her') }} every success in life.
        </div>
    @else
        <table class="tc">
            @foreach([
                'Name of the student'                => $student->name,
                "Father's name"                      => $student->father_name ?: '—',
                "Mother's name"                      => $student->mother_name ?: '—',
                'Admission number'                   => $student->admission_no ?: $student->username,
                'Date of birth (as per records)'     => $student->date_of_birth?->format('d-m-Y') ?: '—',
                'Date of admission'                  => $student->created_at?->format('d-m-Y'),
                'Class in which last studied'        => $class ?: '—',
                'Academic session'                   => $sess,
                'Whether all dues paid'              => $dues > 0 ? 'No — ₹'.number_format($dues, 0).' pending' : 'Yes',
                'Date of leaving'                    => $leaving->format('d-m-Y'),
                'Reason for leaving'                 => $reason ?: "Parent's request",
                'General conduct'                    => $conduct ?: 'Good',
            ] as $label => $value)
                <tr><td>{{ $loop->iteration }}.</td><td>{{ $label }}</td><td>{{ $value }}</td></tr>
            @endforeach
        </table>
    @endif

    <div class="sign">
        <div>Class Teacher</div>
        <div>Principal<br><small>(Seal &amp; signature)</small></div>
    </div>
</div>
</body>
</html>
