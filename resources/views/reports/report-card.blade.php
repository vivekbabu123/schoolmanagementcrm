<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Report Card — {{ $student->name }} — {{ $card['exam'] }}</title>
    <style>
        * { box-sizing: border-box; }
        body { margin: 0; background: #f3f4f6; font-family: "Segoe UI", Arial, sans-serif; color: #111827; font-size: 14px; }
        .toolbar { max-width: 800px; margin: 20px auto 0; padding: 0 16px; display: flex; gap: 8px; justify-content: flex-end; }
        .toolbar button, .toolbar a { padding: 8px 16px; border-radius: 6px; border: 1px solid #d1d5db; background: #fff; color: #111827; font-size: 14px; cursor: pointer; text-decoration: none; }
        .toolbar .primary { background: #1d4ed8; border-color: #1d4ed8; color: #fff; font-weight: 600; }
        .card { max-width: 800px; margin: 12px auto 24px; background: #fff; border: 2px solid #111827; padding: 28px 32px; }
        .head { text-align: center; border-bottom: 2px solid #111827; padding-bottom: 12px; }
        .inst-name { font-size: 24px; font-weight: 700; text-transform: uppercase; letter-spacing: .5px; margin: 0; }
        .inst-contact { color: #4b5563; font-size: 12.5px; margin-top: 4px; }
        .title { display: inline-block; margin-top: 10px; padding: 4px 16px; background: #111827; color: #fff; font-weight: 700; letter-spacing: 2px; font-size: 13px; }
        .sub { margin-top: 6px; font-weight: 600; }
        .grid { display: grid; grid-template-columns: 1fr 1fr; gap: 6px 24px; margin: 16px 0; }
        .grid div span { color: #6b7280; display: inline-block; min-width: 110px; }
        table { width: 100%; border-collapse: collapse; margin-bottom: 14px; }
        th, td { border: 1px solid #9ca3af; padding: 7px 10px; text-align: left; }
        th { background: #f3f4f6; font-weight: 600; font-size: 13px; }
        td.c, th.c { text-align: center; white-space: nowrap; }
        tr.total td { font-weight: 700; background: #f9fafb; }
        .fail { color: #b91c1c; font-weight: 700; }
        .muted { color: #9ca3af; }
        .stats { display: grid; grid-template-columns: repeat(4, 1fr); gap: 10px; margin-bottom: 14px; }
        .stat { border: 1px solid #d1d5db; padding: 10px; text-align: center; }
        .stat .v { font-size: 20px; font-weight: 700; }
        .stat .l { font-size: 12px; color: #6b7280; margin-top: 2px; }
        .result-pass { color: #15803d; }
        .result-fail { color: #b91c1c; }
        .note { background: #fffbeb; border: 1px solid #fde68a; color: #92400e; padding: 8px 10px; margin-bottom: 12px; font-size: 13px; }
        .scale { font-size: 11.5px; color: #4b5563; margin-bottom: 8px; }
        .signs { display: flex; justify-content: space-between; gap: 16px; margin-top: 48px; }
        .sign { flex: 1; text-align: center; border-top: 1px solid #111827; padding-top: 4px; font-size: 12.5px; }
        @media (max-width: 600px) {
            .card { padding: 20px 14px; }
            .grid { grid-template-columns: 1fr; }
            .stats { grid-template-columns: repeat(2, 1fr); }
            th, td { padding: 6px; font-size: 12.5px; }
        }
        @media print {
            body { background: #fff; }
            .toolbar { display: none; }
            .card { margin: 0; max-width: none; }
            @page { size: A4 portrait; margin: 12mm; }
        }
    </style>
</head>
<body>

<div class="toolbar">
    <a href="{{ url()->previous() }}">&larr; Back</a>
    <button type="button" class="primary" onclick="window.print()">Print / Save PDF</button>
</div>

<div class="card">
    <div class="head">
        <h1 class="inst-name">{{ $institute->name }}</h1>
        @if($institute->phone || $institute->email)
            <div class="inst-contact">
                {{ collect([$institute->phone ? 'Ph: '.$institute->phone : null, $institute->email])->filter()->implode('  ·  ') }}
            </div>
        @endif
        <div class="title">REPORT CARD</div>
        <div class="sub">{{ $card['exam'] }}@if($card['session']) &nbsp;·&nbsp; Session {{ $card['session']->label }}@endif</div>
    </div>

    <div class="grid">
        <div><span>Student Name</span> <strong>{{ $student->name }}</strong></div>
        <div><span>Class</span> {{ $card['class']?->name ?? '—' }}{{ $student->section && $student->edu_class_id === $card['class']?->id ? ' - '.$student->section->name : '' }}</div>
        @if($student->guardian)
            <div><span>Parent/Guardian</span> {{ $student->guardian->name }}</div>
        @endif
        @if($card['attendance'])
            <div><span>Attendance</span> {{ $card['attendance']['attended'] }} / {{ $card['attendance']['total'] }} days ({{ $card['attendance']['pct'] }}%)</div>
        @endif
    </div>

    @if($card['incomplete'])
        <div class="note">Some subject results have not been entered yet. Totals cover only the subjects shown with marks.</div>
    @endif

    <table>
        <thead>
            <tr>
                <th style="width:40px" class="c">#</th>
                <th>Subject</th>
                <th class="c">Max Marks</th>
                <th class="c">Pass Marks</th>
                <th class="c">Marks Obtained</th>
                <th class="c">Grade</th>
                <th class="c">Result</th>
            </tr>
        </thead>
        <tbody>
            @foreach($card['rows'] as $i => $row)
                <tr>
                    <td class="c">{{ $i + 1 }}</td>
                    <td>
                        {{ $row['subject'] }}
                        @if($row['remarks'])<div class="muted" style="font-size:12px">{{ $row['remarks'] }}</div>@endif
                    </td>
                    <td class="c">{{ rtrim(rtrim(number_format($row['max'], 2), '0'), '.') }}</td>
                    <td class="c">{{ rtrim(rtrim(number_format($row['pass'], 2), '0'), '.') }}</td>
                    @if($row['obtained'] === null)
                        <td class="c muted" colspan="3">Result not entered</td>
                    @else
                        <td class="c {{ $row['result'] !== 'pass' ? 'fail' : '' }}">{{ rtrim(rtrim(number_format($row['obtained'], 2), '0'), '.') }}</td>
                        <td class="c">{{ $row['grade'] ?? '—' }}</td>
                        <td class="c {{ $row['result'] !== 'pass' ? 'fail' : '' }}">{{ ucfirst($row['result']) }}</td>
                    @endif
                </tr>
            @endforeach
            <tr class="total">
                <td></td>
                <td>Total</td>
                <td class="c">{{ rtrim(rtrim(number_format($card['max_total'], 2), '0'), '.') }}</td>
                <td></td>
                <td class="c">{{ rtrim(rtrim(number_format($card['total'], 2), '0'), '.') }}</td>
                <td class="c">{{ $card['grade'] ?? '—' }}</td>
                <td class="c {{ $card['result'] === 'FAIL' ? 'fail' : '' }}">{{ $card['result'] ?? '—' }}</td>
            </tr>
        </tbody>
    </table>

    <div class="stats">
        <div class="stat"><div class="v">{{ $card['percentage'] }}%</div><div class="l">Percentage</div></div>
        <div class="stat"><div class="v">{{ $card['grade'] ?? '—' }}</div><div class="l">Overall Grade</div></div>
        <div class="stat"><div class="v">{{ $card['rank'] ? $card['rank'].' / '.$card['class_size'] : '—' }}</div><div class="l">Class Rank</div></div>
        <div class="stat"><div class="v {{ $card['result'] === 'PASS' ? 'result-pass' : 'result-fail' }}">{{ $card['result'] ?? '—' }}</div><div class="l">Result</div></div>
    </div>

    <div class="scale">
        Grading: A+ (90%+) · A (80–89) · B+ (70–79) · B (60–69) · C (50–59) · D (35–49) · F (below 35)
    </div>

    <div class="signs">
        <div class="sign">Class Teacher</div>
        <div class="sign">Parent / Guardian</div>
        <div class="sign">Principal</div>
    </div>
</div>

</body>
</html>
