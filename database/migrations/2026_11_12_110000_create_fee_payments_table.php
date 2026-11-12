<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

// fee_collections stored one paid_amount that each "Collect" overwrote, so a
// second installment erased the first (₹2000 then ₹3000 on a ₹5000 bill
// showed ₹3000 paid, with no record of the ₹2000). Each installment is now
// its own fee_payments row with its own receipt; fee_collections.paid_amount
// becomes a cached SUM of these rows.
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('fee_payments', function (Blueprint $table) {
            $table->id();
            $table->foreignId('institute_id')->constrained()->cascadeOnDelete();
            $table->foreignId('fee_collection_id')->constrained('fee_collections')->cascadeOnDelete();
            $table->decimal('amount', 10, 2);
            $table->date('paid_on');
            $table->string('payment_mode', 20)->default('cash');
            $table->string('receipt_number')->unique();
            $table->string('remarks')->nullable();
            $table->foreignId('collected_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
            $table->index(['institute_id', 'paid_on']);
        });

        // Existing collections only ever kept their latest payment, so the
        // best history we can reconstruct is one payment row per collection.
        $rows = DB::table('fee_collections')
            ->join('fee_structures', 'fee_structures.id', '=', 'fee_collections.fee_structure_id')
            ->where('fee_collections.paid_amount', '>', 0)
            ->select('fee_collections.*', 'fee_structures.institute_id')
            ->get();

        foreach ($rows as $row) {
            DB::table('fee_payments')->insert([
                'institute_id'      => $row->institute_id,
                'fee_collection_id' => $row->id,
                'amount'            => $row->paid_amount,
                'paid_on'           => $row->paid_date ?? substr((string) $row->updated_at, 0, 10),
                'payment_mode'      => 'cash',
                'receipt_number'    => $row->receipt_number ?? 'RCP-LEGACY-' . $row->id,
                'remarks'           => $row->remarks,
                'collected_by'      => $row->collected_by,
                'created_at'        => $row->updated_at,
                'updated_at'        => $row->updated_at,
            ]);
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('fee_payments');
    }
};
