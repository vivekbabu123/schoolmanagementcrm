<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

// Late fee fines. The rule lives on the fee structure; each bill stores the
// fine accrued so far in fee_collections.fine_amount (refreshed daily and
// whenever a payment is taken), so the payable total is amount + fine.
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('fee_structures', function (Blueprint $table) {
            $table->enum('late_fine_type', ['none', 'per_day', 'fixed'])->default('none')->after('due_day');
            $table->decimal('late_fine_amount', 10, 2)->default(0)->after('late_fine_type');
            $table->unsignedSmallInteger('late_fine_grace_days')->default(0)->after('late_fine_amount');
            $table->decimal('late_fine_max', 10, 2)->nullable()->after('late_fine_grace_days');
        });

        Schema::table('fee_collections', function (Blueprint $table) {
            $table->decimal('fine_amount', 10, 2)->default(0)->after('concession_amount');
            $table->boolean('fine_waived')->default(false)->after('fine_amount');
        });
    }

    public function down(): void
    {
        Schema::table('fee_collections', function (Blueprint $table) {
            $table->dropColumn(['fine_amount', 'fine_waived']);
        });

        Schema::table('fee_structures', function (Blueprint $table) {
            $table->dropColumn(['late_fine_type', 'late_fine_amount', 'late_fine_grace_days', 'late_fine_max']);
        });
    }
};
