<?php
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void {
        Schema::create('timetables', function (Blueprint $table) {
            $table->id();
            $table->foreignId('institute_id')->constrained()->cascadeOnDelete();
            $table->foreignId('edu_class_id')->constrained('edu_classes')->cascadeOnDelete();
            $table->foreignId('section_id')->nullable()->constrained('sections')->nullOnDelete();
            $table->foreignId('teacher_id')->nullable()->constrained('users')->nullOnDelete();
            $table->enum('day_of_week', ['monday','tuesday','wednesday','thursday','friday','saturday']);
            $table->tinyInteger('period_number');
            $table->string('subject');
            $table->time('start_time')->nullable();
            $table->time('end_time')->nullable();
            $table->string('room')->nullable();
            $table->timestamps();

            $table->unique(['institute_id','edu_class_id','section_id','day_of_week','period_number'], 'unique_period_slot');
            $table->index(['teacher_id','day_of_week']);
            $table->index(['edu_class_id','section_id','day_of_week']);
        });
    }

    public function down(): void { Schema::dropIfExists('timetables'); }
};
