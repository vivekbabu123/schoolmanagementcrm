<?php
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void {
        Schema::create('leave_applications', function (Blueprint $table) {
            $table->id();
            $table->foreignId('institute_id')->constrained()->cascadeOnDelete();
            $table->foreignId('user_id')->constrained('users')->cascadeOnDelete();
            $table->enum('leave_type', ['sick','casual','emergency','maternity','other'])->default('casual');
            $table->date('from_date');
            $table->date('to_date');
            $table->unsignedTinyInteger('total_days')->default(1);
            $table->text('reason');
            $table->enum('status', ['pending','approved','rejected'])->default('pending');
            $table->foreignId('reviewed_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('reviewed_at')->nullable();
            $table->text('reviewer_remarks')->nullable();
            $table->timestamps();
            $table->index(['institute_id','status']);
            $table->index(['user_id','status']);
        });
    }
    public function down(): void { Schema::dropIfExists('leave_applications'); }
};