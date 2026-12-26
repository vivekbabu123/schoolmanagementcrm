<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

// Daily homework diary: a teacher gives homework to a class (or one
// section); students and their parents see it on their dashboards.
return new class extends Migration {
    public function up(): void
    {
        Schema::create('homeworks', function (Blueprint $table) {
            $table->id();
            $table->foreignId('institute_id')->constrained()->cascadeOnDelete();
            $table->foreignId('academic_session_id')->nullable()->constrained()->nullOnDelete();
            $table->foreignId('edu_class_id')->constrained('edu_classes')->cascadeOnDelete();
            // Cascade (not set-null) so deleting a class, which also deletes
            // its sections, reaches this table by one kind of action only.
            $table->foreignId('section_id')->nullable()->constrained('sections')->cascadeOnDelete();
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->string('subject', 100);
            $table->string('title', 200);
            $table->text('description')->nullable();
            $table->date('assigned_on');
            $table->date('due_date')->nullable();
            $table->string('attachment_path')->nullable();
            $table->string('attachment_name')->nullable();
            $table->timestamps();

            $table->index(['edu_class_id', 'assigned_on']);
            $table->index(['institute_id', 'assigned_on']);
            $table->index(['created_by', 'assigned_on']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('homeworks');
    }
};
