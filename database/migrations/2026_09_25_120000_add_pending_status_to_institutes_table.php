<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    /**
     * Self-registered institutes now start as "pending" until a SuperAdmin
     * approves them, instead of going live immediately. Only institutes.status
     * needs this - users.status never uses "pending".
     */
    public function up(): void
    {
        DB::statement("ALTER TABLE institutes MODIFY status ENUM('active','inactive','pending') NOT NULL DEFAULT 'active'");
    }

    public function down(): void
    {
        DB::table('institutes')->where('status', 'pending')->update(['status' => 'inactive']);
        DB::statement("ALTER TABLE institutes MODIFY status ENUM('active','inactive') NOT NULL DEFAULT 'active'");
    }
};
