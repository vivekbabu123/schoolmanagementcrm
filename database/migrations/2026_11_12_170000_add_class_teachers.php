<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

// Class teachers mark their own class's daily attendance (previously only
// the admin could). Assigned per section; the class-level column covers
// classes without sections, or a teacher in charge of the whole class.
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('edu_classes', function (Blueprint $table) {
            $table->foreignId('class_teacher_id')->nullable()->after('order')->constrained('users')->nullOnDelete();
        });

        Schema::table('sections', function (Blueprint $table) {
            $table->foreignId('class_teacher_id')->nullable()->after('capacity')->constrained('users')->nullOnDelete();
        });
    }

    public function down(): void
    {
        Schema::table('sections', function (Blueprint $table) {
            $table->dropConstrainedForeignId('class_teacher_id');
        });

        Schema::table('edu_classes', function (Blueprint $table) {
            $table->dropConstrainedForeignId('class_teacher_id');
        });
    }
};
