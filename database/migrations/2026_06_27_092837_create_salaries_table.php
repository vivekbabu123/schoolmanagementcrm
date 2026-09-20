<?php
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void {
        Schema::create('salaries', function (Blueprint $table) {
            $table->id();
            $table->foreignId('institute_id')->constrained()->cascadeOnDelete();
            $table->foreignId('user_id')->constrained('users')->cascadeOnDelete();
            $table->tinyInteger('month');
            $table->smallInteger('year');
            $table->decimal('basic_salary', 10, 2)->default(0);
            $table->decimal('allowances',   10, 2)->default(0);
            $table->decimal('deductions',   10, 2)->default(0);
            $table->decimal('net_salary',   10, 2)->default(0);
            $table->enum('status', ['pending','paid'])->default('pending');
            $table->date('paid_date')->nullable();
            $table->enum('payment_method', ['cash','bank_transfer','cheque'])->nullable();
            $table->string('receipt_number')->unique()->nullable();
            $table->text('remarks')->nullable();
            $table->foreignId('generated_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
            $table->unique(['user_id','month','year']);
            $table->index(['institute_id','month','year']);
        });
    }
    public function down(): void { Schema::dropIfExists('salaries'); }
};