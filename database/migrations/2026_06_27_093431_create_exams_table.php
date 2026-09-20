<?php
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void {
        Schema::create('exams', function (Blueprint $table) {
            $table->id();
            $table->foreignId('institute_id')->constrained()->cascadeOnDelete();
            $table->foreignId('edu_class_id')->constrained('edu_classes')->cascadeOnDelete();
            $table->string('name');
            $table->string('subject');
            $table->date('exam_date');
            $table->time('start_time')->nullable();
            $table->tinyInteger('duration_minutes')->nullable();
            $table->decimal('max_marks',6,2)->default(100);
            $table->decimal('pass_marks',6,2)->default(35);
            $table->enum('status',['scheduled','ongoing','completed','cancelled'])->default('scheduled');
            $table->text('instructions')->nullable();
            $table->foreignId('created_by')->constrained('users')->cascadeOnDelete();
            $table->timestamps();
            $table->index(['institute_id','exam_date']);
        });
    }
    public function down(): void { Schema::dropIfExists('exams'); }
};