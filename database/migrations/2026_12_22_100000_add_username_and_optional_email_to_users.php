<?php

use App\Models\Institute;
use App\Support\LoginId;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

// Students and parents often have no email. Every user now gets a Login ID
// (username) and email becomes optional; login accepts email, Login ID or
// mobile number (see AuthController::login).
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->string('username', 30)->nullable()->unique()->after('name');
        });

        Schema::table('users', function (Blueprint $table) {
            $table->string('email')->nullable()->change();
        });

        // Backfill one at a time so each new ID sees the previous ones.
        $institutes = Institute::all()->keyBy('id');

        DB::table('users')->whereNull('username')->orderBy('id')->get(['id', 'institute_id'])
            ->each(function ($row) use ($institutes) {
                DB::table('users')->where('id', $row->id)->update([
                    'username' => LoginId::generate($institutes->get($row->institute_id)),
                ]);
            });
    }

    public function down(): void
    {
        DB::table('users')->whereNull('email')->update([
            'email' => DB::raw("CONCAT('no-email-', id, '@invalid.local')"),
        ]);

        Schema::table('users', function (Blueprint $table) {
            $table->string('email')->nullable(false)->change();
        });

        Schema::table('users', function (Blueprint $table) {
            $table->dropUnique(['username']);
            $table->dropColumn('username');
        });
    }
};
