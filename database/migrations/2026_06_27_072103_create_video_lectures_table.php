<?php
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void {
        Schema::create('video_lectures', function (Blueprint $table) {
            $table->id();
            $table->foreignId('institute_id')->constrained('institutes')->cascadeOnDelete();
            $table->foreignId('edu_class_id')->nullable()->constrained('edu_classes')->nullOnDelete();
            $table->foreignId('section_id')->nullable()->constrained('sections')->nullOnDelete();
            $table->foreignId('uploaded_by')->constrained('users')->cascadeOnDelete();
            $table->string('title');
            $table->text('description')->nullable();
            $table->enum('video_type', ['youtube','upload','link'])->default('youtube');
            $table->string('video_url')->nullable();              // youtube link or external link
            $table->string('file_path')->nullable();              // for uploaded videos
            $table->unsignedSmallInteger('duration_minutes')->nullable();
            $table->string('subject')->nullable();
            $table->boolean('is_published')->default(false);
            $table->timestamp('published_at')->nullable();
            $table->timestamps();
            $table->index(['institute_id','edu_class_id','is_published']);
        });
    }
    public function down(): void { Schema::dropIfExists('video_lectures'); }
};
