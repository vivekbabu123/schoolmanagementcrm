<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Receipt {{ $payment->receipt_number }} — {{ $institute->name }}</title>
    <style>
        * { box-sizing: border-box; }
        body { margin: 0; background: #f3f4f6; font-family: "Segoe UI", Arial, sans-serif; color: #111827; font-size: 14px; }
        .toolbar { max-width: 720px; margin: 20px auto 0; padding: 0 16px; display: flex; gap: 8px; justify-content: flex-end; }
        .toolbar button, .toolbar a { padding: 8px 16px; border-radius: 6px; border: 1px solid #d1d5db; background: #fff; color: #111827; font-size: 14px; cursor: pointer; text-decoration: none; }
        .toolbar .primary { background: #15803d; border-color: #15803d; color: #fff; font-weight: 600; }
        .receipt { max-width: 720px; margin: 12px auto 24px; background: #fff; border: 1px solid #d1d5db; border-radius: 8px; padding: 28px 32px; }
        .head { text-align: center; border-bottom: 2px solid #111827; padding-bottom: 12px; }
        .inst-name { font-size: 22px; font-weight: 700; text-transform: uppercase; letter-spacing: .5px; margin: 0; }
        .inst-contact { color: #4b5563; font-size: 12.5px; margin-top: 4px; }
        .head-row { display: flex; align-items: center; justify-content: center; gap: 14px; }
        .head-row img { width: 64px; height: 64px; object-fit: contain; }
        .inst-tag { font-style: italic; color: #4b5563; font-size: 12.5px; }
        .bank { margin-top: 14px; padding: 8px 10px; border: 1px dashed #9ca3af; font-size: 12.5px; }
        .title { display: inline-block; margin-top: 10px; padding: 3px 14px; border: 1px solid #111827; font-weight: 700; letter-spacing: 2px; font-size: 13px; }
        .meta { display: flex; justify-content: space-between; flex-wrap: wrap; gap: 6px; margin: 16px 0 12px; font-size: 13.5px; }
        .grid { display: grid; grid-template-columns: 1fr 1fr; gap: 6px 24px; margin-bottom: 16px; }
        .grid div span { color: #6b7280; display: inline-block; min-width: 110px; }
        table { width: 100%; border-collapse: collapse; margin-bottom: 12px; }
        th, td { border: 1px solid #d1d5db; padding: 8px 10px; text-align: left; }
        th { background: #f9fafb; font-weight: 600; font-size: 13px; }
        td.num, th.num { text-align: right; white-space: nowrap; }
        .words { background: #f9fafb; border: 1px dashed #9ca3af; padding: 8px 10px; margin-bottom: 12px; }
        .summary { margin-left: auto; width: 280px; }
        .summary td { border: none; padding: 3px 0; }
        .summary tr.bal td { font-weight: 700; border-top: 1px solid #111827; padding-top: 6px; }
        .foot { display: flex; justify-content: space-between; align-items: flex-end; margin-top: 36px; font-size: 12px; color: #4b5563; }
        .sign { text-align: center; border-top: 1px solid #111827; padding-top: 4px; min-width: 180px; color: #111827; }
        .badge { display: inline-block; padding: 2px 8px; border-radius: 4px; font-size: 12px; font-weight: 700; }
        .badge-paid { background: #dcfce7; color: #166534; }
        .badge-partial { background: #fef3c7; color: #92400e; }
        .receipt { position: relative; overflow: hidden; }
        .void-stamp { position: absolute; top: 42%; left: 50%; transform: translate(-50%, -50%) rotate(-18deg); font-size: 72px; font-weight: 800; letter-spacing: 6px; color: rgba(185, 28, 28, .18); border: 6px solid rgba(185, 28, 28, .18); padding: 4px 24px; pointer-events: none; white-space: nowrap; }
        .void-note { background: #fef2f2; border: 1px solid #fecaca; color: #991b1b; padding: 8px 10px; margin-bottom: 12px; font-size: 13px; }
        @media (max-width: 560px) {
            .void-stamp { font-size: 40px; }
            .receipt { padding: 20px 16px; }
            .grid { grid-template-columns: 1fr; }
            .summary { width: 100%; }
        }
        @media print {
            body { background: #fff; }
            .toolbar { display: none; }
            .receipt { border: none; margin: 0; max-width: none; padding: 0; }
            @page { size: A5 landscape; margin: 10mm; }
        }
    </style>
</head>
<body>

<div class="toolbar">
    <a href="{{ url()->previous() }}">&larr; Back</a>
    <button type="button" class="primary" onclick="window.print()">Print / Save PDF</button>
</div>

<div class="receipt">
    @if($payment->isCancelled())
        <div class="void-stamp">CANCELLED</div>
    @endif
    <div class="head">
        <div class="head-row">
            @if($institute->logo)
                <img src="{{ $institute->logoUrl() }}" alt="">
            @endif
            <div>
                <h1 class="inst-name">{{ $institute->name }}</h1>
                @if($institute->tagline)<div class="inst-tag">{{ $institute->tagline }}</div>@endif
            </div>
        </div>
        @if($institute->fullAddress())
            <div class="inst-contact">{{ $institute->fullAddress() }}</div>
        @endif
        @if($institute->phone || $institute->alt_phone || $institute->email || $institute->website)
            <div class="inst-contact">
                {{ collect([
                    $institute->phone ? 'Ph: '.\App\Support\Phone::format($institute->phone).($institute->alt_phone ? ', '.\App\Support\Phone::format($institute->alt_phone) : '') : null,
                    $institute->email,
                    $institute->website ? preg_replace('#^https?://#', '', $institute->website) : null,
                ])->filter()->implode('  ·  ') }}
            </div>
        @endif
        @if($institute->board || $institute->affiliation_no || $institute->gstin)
            <div class="inst-contact">
                {{ collect([
                    $institute->board ? $institute->board.($institute->affiliation_no ? ' Affiliation No. '.$institute->affiliation_no : '') : ($institute->affiliation_no ? 'Affiliation No. '.$institute->affiliation_no : null),
                    $institute->gstin ? 'GSTIN '.$institute->gstin : null,
                ])->filter()->implode('  ·  ') }}
            </div>
        @endif
        <div class="title">FEE RECEIPT</div>
    </div>

    <div class="meta">
        <div><strong>Receipt No:</strong> {{ $payment->receipt_number }}</div>
        <div><strong>Date:</strong> {{ $payment->paid_on->format('d M Y') }}</div>
        @if($session)<div><strong>Session:</strong> {{ $session->label }}</div>@endif
    </div>

    @if($payment->isCancelled())
        <div class="void-note">
            <strong>This receipt was cancelled</strong> on {{ $payment->cancelled_at->format('d M Y, h:i A') }}
            by {{ $payment->cancelledBy?->name ?? '—' }}. Reason: {{ $payment->cancel_reason }}.
            This amount is not counted towards the fee.
        </div>
    @endif

    <div class="grid">
        <div><span>Student</span> <strong>{{ $student?->name ?? '—' }}</strong></div>
        <div><span>Class</span> {{ $student?->eduClass?->name ?? '—' }}{{ $student?->section ? ' - '.$student->section->name : '' }}</div>
        @if($student?->guardian)
            <div><span>Parent/Guardian</span> {{ $student->guardian->name }}</div>
        @endif
        <div><span>Payment Mode</span> {{ $payment->modeLabel() }}</div>
    </div>

    <table>
        <thead>
            <tr>
                <th>Particulars</th>
                <th>Due Date</th>
                <th class="num">Amount Received</th>
            </tr>
        </thead>
        <tbody>
            <tr>
                <td>
                    {{ $structure?->name ?? 'Fee' }}
                    @if($structure) <span style="color:#6b7280">({{ $structure->frequencyLabel() }})</span> @endif
                    @if($payment->remarks)<div style="color:#6b7280;font-size:12.5px;margin-top:2px">{{ $payment->remarks }}</div>@endif
                </td>
                <td>{{ $collection->due_date->format('d M Y') }}</td>
                <td class="num"><strong>₹{{ number_format((float) $payment->amount, 2) }}</strong></td>
            </tr>
        </tbody>
    </table>

    <div class="words"><strong>In words:</strong> {{ $inWords }}</div>

    <table class="summary">
        @if((float) $collection->concession_amount > 0)
            <tr><td>Fee</td><td class="num">₹{{ number_format($collection->grossAmount(), 2) }}</td></tr>
            <tr><td>Concession</td><td class="num">− ₹{{ number_format((float) $collection->concession_amount, 2) }}</td></tr>
        @endif
        @if((float) $collection->fine_amount > 0)
            <tr><td>Late fine</td><td class="num">+ ₹{{ number_format((float) $collection->fine_amount, 2) }}</td></tr>
        @endif
        <tr><td>Total {{ (float) $collection->concession_amount > 0 || (float) $collection->fine_amount > 0 ? 'payable' : 'fee' }}</td><td class="num">₹{{ number_format($collection->payable(), 2) }}</td></tr>
        <tr><td>Paid till this receipt</td><td class="num">₹{{ number_format($paidTillNow, 2) }}</td></tr>
        <tr class="bal">
            <td>Balance due</td>
            <td class="num">
                ₹{{ number_format($balance, 2) }}
                <span class="badge {{ $balance > 0 ? 'badge-partial' : 'badge-paid' }}">{{ $balance > 0 ? 'PARTIAL' : 'PAID' }}</span>
            </td>
        </tr>
    </table>

    @if($institute->hasBankDetails())
        <div class="bank">
            <strong>Pay fees to:</strong>
            {{ collect([
                $institute->bank_account_name,
                $institute->bank_name,
                $institute->bank_account_no ? 'A/c '.$institute->bank_account_no : null,
                $institute->bank_ifsc ? 'IFSC '.$institute->bank_ifsc : null,
                $institute->bank_branch ? $institute->bank_branch.' branch' : null,
            ])->filter()->implode(' · ') }}
            @if($institute->upi_id)<br><strong>UPI:</strong> {{ $institute->upi_id }}@endif
        </div>
    @endif

    <div class="foot">
        <div>
            Received by: {{ $payment->collectedBy?->name ?? '—' }}<br>
            This is a computer-generated receipt.
        </div>
        <div class="sign">
            Authorised Signatory
            @if($institute->principal_name)<br><span style="color:#4b5563">{{ $institute->principal_name }}, Principal</span>@endif
        </div>
    </div>
</div>

</body>
</html>
