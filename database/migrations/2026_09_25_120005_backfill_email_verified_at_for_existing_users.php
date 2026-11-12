<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    /**
     * Email verification is new - without this, every account created
     * before today (which never went through a verification step) would
     * suddenly be locked out by the new "must verify email" gate. Users
     * that already existed and were trusted are grandfathered in as
     * verified rather than being asked to verify after the fact.
     */
    public function up(): void
    {
        DB::table('users')
            ->whereNull('email_verified_at')
            ->update(['email_verified_at' => now()]);
    }

    public function down(): void
    {
        // Not reversible - we don't know which rows were genuinely
        // verified vs backfilled.
    }
};
