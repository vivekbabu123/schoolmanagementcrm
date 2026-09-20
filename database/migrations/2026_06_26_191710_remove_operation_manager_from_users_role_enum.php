<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        // Reassign any operation_manager users to student before altering the enum
        DB::table('users')->where('role', 'operation_manager')->update(['role' => 'student']);

        DB::statement("ALTER TABLE users MODIFY COLUMN role ENUM('superadmin','teacher','student') NOT NULL DEFAULT 'student'");
    }

    public function down(): void
    {
        DB::statement("ALTER TABLE users MODIFY COLUMN role ENUM('superadmin','teacher','student','operation_manager') NOT NULL DEFAULT 'student'");
    }
};
