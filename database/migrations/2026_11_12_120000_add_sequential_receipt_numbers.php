<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

// Receipts move from random "RCP-A3F9B2C1" to sequential "RPS/2026-27/0001"
// (institute prefix / session / running number), which schools need for
// audits and accounts.
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('institutes', function (Blueprint $table) {
            // Null = derive from the institute's initials (see Institute::receiptPrefix()).
            $table->string('receipt_prefix', 10)->nullable()->after('logo');
        });

        // One running counter per institute per academic session. Keyed on
        // the session label rather than an FK so payments on legacy
        // session-less bills can still share a fiscal-year counter.
        Schema::create('receipt_sequences', function (Blueprint $table) {
            $table->id();
            $table->foreignId('institute_id')->constrained()->cascadeOnDelete();
            $table->string('session_label', 30);
            $table->unsignedInteger('last_number')->default(0);
            $table->timestamps();
            $table->unique(['institute_id', 'session_label']);
        });

        // Two institutes can share a prefix (both "RPS"), so a receipt
        // number is only unique within its institute.
        Schema::table('fee_payments', function (Blueprint $table) {
            $table->dropUnique(['receipt_number']);
            $table->unique(['institute_id', 'receipt_number']);
        });

        // fee_collections.receipt_number is now only a mirror of the latest
        // payment's receipt, so it can no longer be globally unique either.
        Schema::table('fee_collections', function (Blueprint $table) {
            $table->dropUnique(['receipt_number']);
            $table->index('receipt_number');
        });
    }

    public function down(): void
    {
        Schema::table('fee_collections', function (Blueprint $table) {
            $table->dropIndex(['receipt_number']);
            $table->unique('receipt_number');
        });

        Schema::table('fee_payments', function (Blueprint $table) {
            $table->dropUnique(['institute_id', 'receipt_number']);
            $table->unique('receipt_number');
        });

        Schema::dropIfExists('receipt_sequences');

        Schema::table('institutes', function (Blueprint $table) {
            $table->dropColumn('receipt_prefix');
        });
    }
};
