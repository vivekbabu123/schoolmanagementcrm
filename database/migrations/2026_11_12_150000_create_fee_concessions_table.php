<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

// Standing per-student discounts (sibling, staff ward, RTE, merit...).
// Applied when bills are generated; each bill records the discount it got
// in fee_collections.concession_amount, while fee_collections.amount stays
// the net payable so balance/status/report logic is unchanged.
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('fee_concessions', function (Blueprint $table) {
            $table->id();
            $table->foreignId('institute_id')->constrained()->cascadeOnDelete();
            $table->foreignId('student_id')->constrained('users')->cascadeOnDelete();
            // NULL = applies to every fee structure; a structure-specific
            // concession for the same student takes precedence.
            $table->foreignId('fee_structure_id')->nullable()->constrained('fee_structures')->cascadeOnDelete();
            $table->enum('type', ['fixed', 'percent']);
            $table->decimal('value', 10, 2);
            $table->string('reason');
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
            $table->index(['institute_id', 'student_id']);
        });

        Schema::table('fee_collections', function (Blueprint $table) {
            $table->decimal('concession_amount', 10, 2)->default(0)->after('amount');
        });
    }

    public function down(): void
    {
        Schema::table('fee_collections', function (Blueprint $table) {
            $table->dropColumn('concession_amount');
        });

        Schema::dropIfExists('fee_concessions');
    }
};
