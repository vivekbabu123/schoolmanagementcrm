<?php
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void {
        Schema::create('study_materials', function (Blueprint $table) {
            $table->id();
            $table->foreignId('institute_id')->constrained()->cascadeOnDelete();
            $table->foreignId('edu_class_id')->nullable()->constrained('edu_classes')->nullOnDelete();
            $table->foreignId('section_id')->nullable()->constrained()->nullOnDelete();
            $table->foreignId('uploaded_by')->constrained('users')->cascadeOnDelete();
            $table->string('title');
            $table->text('description')->nullable();
            $table->string('subject')->nullable();
            $table->string('file_path');
            $table->string('file_name');
            $table->unsignedBigInteger('file_size')->default(0);
            $table->enum('file_type',['pdf','doc','ppt','image','other'])->default('pdf');
            $table->boolean('is_published')->default(true);
            $table->boolean('allow_download')->default(false);
            $table->timestamp('published_at')->nullable();
            $table->timestamps();
            $table->index(['institute_id','is_published']);
        });
    }
    public function down(): void { Schema::dropIfExists('study_materials'); }
};