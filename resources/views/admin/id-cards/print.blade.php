<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>ID Cards — {{ $title }} — {{ $school->name }}</title>
    <style>
        @page { size: A4; margin: 8mm; }
        * { box-sizing: border-box; -webkit-print-color-adjust: exact; print-color-adjust: exact; }
        body { margin: 0; background: #eef2f7; font-family: "Segoe UI", Arial, sans-serif; color: #0f172a; }
        .toolbar { display: flex; gap: 8px; justify-content: center; padding: 14px; }
        .toolbar button { padding: 9px 18px; border-radius: 8px; border: 0; background: #2563eb; color: #fff; font-weight: 600; cursor: pointer; font-size: 14px; }
        .toolbar span { align-self: center; color: #475569; font-size: 13px; }
        .sheet { display: grid; grid-template-columns: repeat(3, 54mm); gap: 6mm 7mm; justify-content: center; padding: 4mm 0 10mm; }
        .card { width: 54mm; height: 86mm; background: #fff; border-radius: 3mm; overflow: hidden; position: relative; box-shadow: 0 1px 4px rgba(15,23,42,.18); break-inside: avoid; display: flex; flex-direction: column; border: .2mm solid #cbd5e1; }
        .top { background: linear-gradient(135deg, #1d4ed8, #2563eb 60%, #3b82f6); color: #fff; padding: 2.4mm 2.5mm 7mm; text-align: center; }
        .top .row { display: flex; align-items: center; gap: 1.6mm; justify-content: center; }
        .top img { width: 7mm; height: 7mm; object-fit: contain; background: #fff; border-radius: 1.5mm; padding: .4mm; }
        .top b { font-size: 2.9mm; line-height: 1.15; text-transform: uppercase; letter-spacing: .1mm; }
        .top small { display: block; font-size: 1.9mm; opacity: .9; margin-top: .6mm; line-height: 1.2; }
        .photo { width: 19mm; height: 23mm; margin: -5.5mm auto 0; border: .8mm solid #fff; border-radius: 2mm; background: #e2e8f0; overflow: hidden; box-shadow: 0 .5mm 1.5mm rgba(0,0,0,.2); display: flex; align-items: center; justify-content: center; color: #64748b; font-size: 6mm; font-weight: 700; }
        .photo img { width: 100%; height: 100%; object-fit: cover; }
        .name { text-align: center; font-weight: 800; font-size: 3.2mm; margin: 1.6mm 2mm 0; line-height: 1.15; }
        .tag { text-align: center; margin-top: .8mm; }
        .tag span { display: inline-block; background: #fef3c7; color: #92400e; font-weight: 700; font-size: 2.1mm; padding: .4mm 2mm; border-radius: 5mm; }
        dl { margin: 1.6mm 2.6mm 0; display: grid; grid-template-columns: 13mm 1fr; row-gap: .5mm; font-size: 2.15mm; line-height: 1.25; }
        dt { color: #64748b; } dd { margin: 0; font-weight: 600; word-break: break-word; }
        .foot { margin-top: auto; display: flex; justify-content: space-between; align-items: flex-end; padding: 0 2.6mm 1.6mm; font-size: 1.8mm; color: #475569; }
        .foot .sign { text-align: center; border-top: .2mm solid #94a3b8; padding-top: .4mm; min-width: 14mm; }
        .bar { height: 1.6mm; background: #f59e0b; }
        @media print { body { background: #fff; } .toolbar { display: none; } .sheet { padding: 0; } .card { box-shadow: none; } .sheet:nth-of-type(n) { break-after: page; } }
    </style>
</head>
<body>
@php
    $logo  = $school->logoUrl();
    $valid = $session?->end_date ? $session->end_date->format('M Y') : now()->endOfYear()->format('M Y');
    $place = collect([$school->city, $school->state])->filter()->implode(', ');
@endphp
<div class="toolbar">
    <span>{{ $people->count() }} cards · {{ $title }} · cut along the edges after printing (Print → A4, scale 100%)</span>
    <button onclick="window.print()">Print</button>
</div>
@foreach($people->chunk(9) as $page)
<div class="sheet">
    @foreach($page as $p)
        @php $isStudent = $p->role === \App\Enums\Role::Student; @endphp
        <div class="card">
            <div class="top">
                <div class="row">
                    @if($logo)<img src="{{ $logo }}" alt="">@endif
                    <b>{{ $school->name }}</b>
                </div>
                <small>{{ $place ?: $school->fullAddress() }}{{ $school->phone ? ' · '.$school->phone : '' }}</small>
            </div>
            <div class="photo">
                @if($p->photo)
                    <img src="{{ route('user.photo', ['user' => $p, 'v' => substr(md5($p->photo), 0, 6)]) }}" alt="">
                @else
                    {{ collect(explode(' ', $p->name))->map(fn ($w) => mb_substr($w, 0, 1))->take(2)->implode('') }}
                @endif
            </div>
            <div class="name">{{ $p->name }}</div>
            <div class="tag"><span>
                @if($isStudent) {{ trim(($p->eduClass?->name ?? '').' '.($p->section?->name ?? '')) }}
                @elseif($p->role === \App\Enums\Role::Teacher) TEACHER
                @else {{ strtoupper($p->designation ?: 'STAFF') }} @endif
            </span></div>
            <dl>
                @if($isStudent)
                    @if($p->roll_no)<dt>Roll no</dt><dd>{{ $p->roll_no }}</dd>@endif
                    <dt>Adm. no</dt><dd>{{ $p->admission_no ?: $p->username }}</dd>
                    @if($p->father_name)<dt>Father</dt><dd>{{ $p->father_name }}</dd>@endif
                    @if($p->date_of_birth)<dt>DOB</dt><dd>{{ $p->date_of_birth->format('d-m-Y') }}</dd>@endif
                    <dt>Mobile</dt><dd>{{ $p->guardian?->phone ?: $p->phone ?: '—' }}</dd>
                @else
                    <dt>Staff ID</dt><dd>{{ $p->username }}</dd>
                    @if($p->subject)<dt>Subject</dt><dd>{{ $p->subject }}</dd>@endif
                    <dt>Mobile</dt><dd>{{ $p->phone ?: '—' }}</dd>
                @endif
                @if($p->address)<dt>Address</dt><dd>{{ \Illuminate\Support\Str::limit($p->address, 42) }}</dd>@endif
            </dl>
            <div class="foot">
                <span>Valid till<br><b>{{ $valid }}</b></span>
                <span class="sign">Principal</span>
            </div>
            <div class="bar"></div>
        </div>
    @endforeach
</div>
@endforeach
</body>
</html>
