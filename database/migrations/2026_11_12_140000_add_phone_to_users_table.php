<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

// Indian schools reach parents by phone/WhatsApp, not email, and the SMS /
// WhatsApp alerts step needs a number to send to. Stored normalised as a
// bare 10-digit mobile (see App\Support\Phone). Not unique: a parent and
// their child may share one family number.
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->string('phone', 15)->nullable()->after('email');
            $table->index('phone');
        });
    }

    public function down(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->dropIndex(['phone']);
            $table->dropColumn('phone');
        });
    }
};
