<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

// Removing a user used to hard-delete the row, which fired ON DELETE CASCADE
// across ~15 tables - deleting a teacher wiped every exam (and its results)
// they had created, deleting a student wiped their fee/payment history.
// Soft deletes keep the row, so those cascades never fire for a normal
// "remove user" action.
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->softDeletes();
        });
    }

    public function down(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->dropSoftDeletes();
        });
    }
};
