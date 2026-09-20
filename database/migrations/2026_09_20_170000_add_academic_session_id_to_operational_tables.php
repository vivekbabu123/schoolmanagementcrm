<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    private array $tables = ['attendances', 'exams', 'timetables', 'quizzes', 'fee_structures', 'fee_collections'];

    public function up(): void
    {
        foreach ($this->tables as $table) {
            Schema::table($table, function (Blueprint $t) {
                $t->foreignId('academic_session_id')->nullable()->after('id')
                    ->constrained('academic_sessions')->nullOnDelete();
                $t->index('academic_session_id');
            });
        }

        // Timetable slots must be unique per session too, otherwise next
        // year's timetable for the same class/section/day/period can never
        // be created because it collides with last year's row. The old index
        // is added first because MySQL uses 'unique_period_slot' to satisfy
        // the institute_id foreign key and refuses to drop it if it would be
        // the only qualifying index at that moment.
        Schema::table('timetables', function (Blueprint $t) {
            $t->unique(
                ['institute_id', 'academic_session_id', 'edu_class_id', 'section_id', 'day_of_week', 'period_number'],
                'unique_period_slot_session'
            );
            $t->dropUnique('unique_period_slot');
        });
    }

    public function down(): void
    {
        Schema::table('timetables', function (Blueprint $t) {
            $t->unique(
                ['institute_id', 'edu_class_id', 'section_id', 'day_of_week', 'period_number'],
                'unique_period_slot'
            );
            $t->dropUnique('unique_period_slot_session');
        });

        foreach ($this->tables as $table) {
            Schema::table($table, function (Blueprint $t) {
                $t->dropConstrainedForeignId('academic_session_id');
            });
        }
    }
};
