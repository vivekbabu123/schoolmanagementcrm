<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    /**
     * Tags every existing Attendance/Exam/Timetable/Quiz/FeeStructure/
     * FeeCollection row with its institute's current academic session, so
     * pre-existing data keeps showing up once these tables are session-scoped.
     */
    public function up(): void
    {
        $institutes = DB::table('institutes')->get(['id']);

        foreach ($institutes as $institute) {
            $sessionId = DB::table('academic_sessions')
                ->where('institute_id', $institute->id)
                ->where('is_current', true)
                ->value('id');

            if (! $sessionId) {
                continue;
            }

            foreach (['exams', 'timetables', 'quizzes', 'fee_structures'] as $table) {
                DB::table($table)
                    ->where('institute_id', $institute->id)
                    ->update(['academic_session_id' => $sessionId]);
            }

            $classIds = DB::table('edu_classes')->where('institute_id', $institute->id)->pluck('id');
            if ($classIds->isNotEmpty()) {
                DB::table('attendances')
                    ->whereIn('edu_class_id', $classIds)
                    ->update(['academic_session_id' => $sessionId]);
            }

            $feeStructureIds = DB::table('fee_structures')->where('institute_id', $institute->id)->pluck('id');
            if ($feeStructureIds->isNotEmpty()) {
                DB::table('fee_collections')
                    ->whereIn('fee_structure_id', $feeStructureIds)
                    ->update(['academic_session_id' => $sessionId]);
            }
        }
    }

    public function down(): void
    {
        foreach (['attendances', 'exams', 'timetables', 'quizzes', 'fee_structures', 'fee_collections'] as $table) {
            DB::table($table)->update(['academic_session_id' => null]);
        }
    }
};
