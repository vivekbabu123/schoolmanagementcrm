<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->foreignId('edu_class_id')->nullable()->after('institute_id')
                  ->constrained('edu_classes')->nullOnDelete();
            $table->foreignId('section_id')->nullable()->after('edu_class_id')
                  ->constrained('sections')->nullOnDelete();
        });
    }

    public function down(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->dropForeign(['edu_class_id']);
            $table->dropForeign(['section_id']);
            $table->dropColumn(['edu_class_id', 'section_id']);
        });
    }
};
