<?php

declare(strict_types=1);

namespace App\Support;

use App\Models\FeeCollection;
use App\Models\FeePayment;
use App\Models\Institute;

// Click-to-chat WhatsApp links (wa.me) with the message already typed.
// Free and needs no API: the admin's own WhatsApp opens, they press Send.
class WhatsApp
{
    public static function link(?string $phone, string $message): ?string
    {
        $phone = Phone::normalize($phone);

        return $phone ? 'https://wa.me/91'.$phone.'?text='.rawurlencode($message) : null;
    }

    public static function feeReminder(FeeCollection $bill): ?string
    {
        $student = $bill->student;
        $parent  = $student?->guardian;
        $school  = Institute::withoutGlobalScopes()->find($student?->institute_id);
        if (! $student || ! $school) {
            return null;
        }

        $fee  = $bill->feeStructure()->withoutGlobalScopes()->value('name') ?? 'Fee';
        $lines = [
            'Namaste '.($parent?->name ?? 'Parent').' ji,',
            '',
            "This is a reminder that {$student->name}'s {$fee} for ".$bill->due_date->format('F Y').' is pending.',
            'Amount due: ₹'.number_format($bill->balance(), 0).((float) $bill->fine_amount > 0 ? ' (includes late fine ₹'.number_format((float) $bill->fine_amount, 0).')' : ''),
            'Due date: '.$bill->due_date->format('d M Y'),
        ];
        if ($school->upi_id) {
            $lines[] = 'Pay by UPI: '.$school->upi_id.' (or from the parent app)';
        }
        $lines[] = '';
        $lines[] = 'Please ignore if already paid. Thank you.';
        $lines[] = '- '.$school->name.($school->phone ? ', '.Phone::format($school->phone) : '');

        return self::link($parent?->phone ?? $student->phone, implode("\n", $lines));
    }

    public static function receipt(FeePayment $payment): ?string
    {
        $bill    = $payment->collection()->withoutGlobalScopes()->first();
        $student = $bill?->student;
        $parent  = $student?->guardian;
        $school  = Institute::withoutGlobalScopes()->find($payment->institute_id);
        if (! $bill || ! $student || ! $school) {
            return null;
        }

        $fee   = $bill->feeStructure()->withoutGlobalScopes()->value('name') ?? 'Fee';
        $lines = [
            'Namaste '.($parent?->name ?? 'Parent').' ji,',
            '',
            'Received with thanks ₹'.number_format((float) $payment->amount, 0)." for {$student->name} - {$fee} (".$bill->due_date->format('M Y').').',
            'Receipt No: '.$payment->receipt_number,
            'Date: '.$payment->paid_on->format('d M Y').' · Mode: '.$payment->modeLabel(),
        ];
        if ($bill->balance() > 0) {
            $lines[] = 'Balance still due: ₹'.number_format($bill->balance(), 0);
        }
        $lines[] = '';
        $lines[] = 'View or download the receipt: '.route('fee-receipts.show', $payment);
        $lines[] = '- '.$school->name;

        return self::link($parent?->phone ?? $student->phone, implode("\n", $lines));
    }

    // A one-line message to start a chat (enquiries, staff).
    public static function hello(?string $phone, string $name, Institute $school): ?string
    {
        return self::link($phone, "Namaste {$name} ji, this is {$school->name}. ");
    }
}
