<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

// Per-institute limits (devices per user, plus optional student/staff caps
// that override the plan's) and one row per logged-in device, which powers
// the SuperAdmin's Live sessions page. Replaces users.session_token.
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('institutes', function (Blueprint $table) {
            $table->unsignedTinyInteger('max_devices')->default(1)->after('plan_expires_at');
            $table->unsignedInteger('student_limit')->nullable()->after('max_devices');
            $table->unsignedInteger('staff_limit')->nullable()->after('student_limit');
        });

        Schema::create('user_devices', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->string('token', 64)->unique(); // sha256 of the token kept in the session
            $table->string('ip_address', 45)->nullable();
            $table->text('user_agent')->nullable();
            $table->timestamp('logged_in_at')->useCurrent();
            $table->timestamp('last_seen_at')->useCurrent()->index();
        });

        Schema::table('users', function (Blueprint $table) {
            $table->dropColumn('session_token');
        });
    }

    public function down(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->string('session_token', 64)->nullable()->after('remember_token');
        });

        Schema::dropIfExists('user_devices');

        Schema::table('institutes', function (Blueprint $table) {
            $table->dropColumn(['max_devices', 'student_limit', 'staff_limit']);
        });
    }
};
