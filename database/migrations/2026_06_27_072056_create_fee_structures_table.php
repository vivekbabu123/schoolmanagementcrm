<?php
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void {
        Schema::create('fee_structures', function (Blueprint $table) {
            $table->id();
            $table->foreignId('institute_id')->constrained('institutes')->cascadeOnDelete();
            $table->foreignId('edu_class_id')->nullable()->constrained('edu_classes')->nullOnDelete();
            $table->string('name');                                              // "Tuition Fee", "Lab Fee"
            $table->decimal('amount', 10, 2);
            $table->enum('frequency', ['one_time','monthly','quarterly','annually'])->default('monthly');
            $table->unsignedTinyInteger('due_day')->default(10);                 // day of month
            $table->text('description')->nullable();
            $table->boolean('is_active')->default(true);
            $table->timestamps();
            $table->index(['institute_id','edu_class_id']);
        });
    }
    public function down(): void { Schema::dropIfExists('fee_structures'); }
};
