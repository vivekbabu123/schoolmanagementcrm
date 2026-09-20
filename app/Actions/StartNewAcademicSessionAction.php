<?php

declare(strict_types=1);

namespace App\Actions;

use App\Models\AcademicSession;

class StartNewAcademicSessionAction
{
    // Flips which session is "current" for an institute. Idempotent - safe
    // to call again for a session that's already current, which happens
    // naturally when promotion runs class-by-class into the same target
    // session across multiple submissions.
    public function execute(AcademicSession $targetSession): void
    {
        AcademicSession::where('institute_id', $targetSession->institute_id)
            ->where('id', '!=', $targetSession->id)
            ->update(['is_current' => false]);

        if (! $targetSession->is_current) {
            $targetSession->update(['is_current' => true]);
        }
    }
}
