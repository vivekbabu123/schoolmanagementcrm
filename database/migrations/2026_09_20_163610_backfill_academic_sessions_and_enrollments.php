<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    /**
     * Run the migrations.
     *
     * Gives every existing institute a "current" academic session (April-to-March,
     * based on today's date) and an enrollment row for every student who already
     * has a class assigned, so existing data has somewhere to attach to once
     * academic_session_id columns are added to the operational tables.
     */
    public function up(): void
    {
        $today = Carbon::now();
        $startYear = $today->month >= 4 ? $today->year : $today->year - 1;
        $endYear   = $startYear + 1;

        $label     = $startYear.'-'.substr((string) $endYear, -2);
        $startDate = Carbon::create($startYear, 4, 1)->toDateString();
        $endDate   = Carbon::create($endYear, 3, 31)->toDateString();

        $institutes = DB::table('institutes')->get(['id']);

        foreach ($institutes as $institute) {
            $sessionId = DB::table('academic_sessions')->insertGetId([
                'institute_id' => $institute->id,
                'label'        => $label,
                'start_date'   => $startDate,
                'end_date'     => $endDate,
                'is_current'   => true,
                'created_at'   => now(),
                'updated_at'   => now(),
            ]);

            $students = DB::table('users')
                ->where('institute_id', $institute->id)
                ->where('role', 'student')
                ->whereNotNull('edu_class_id')
                ->get(['id', 'edu_class_id', 'section_id']);

            foreach ($students as $student) {
                DB::table('enrollments')->insert([
                    'institute_id'        => $institute->id,
                    'academic_session_id' => $sessionId,
                    'student_id'          => $student->id,
                    'edu_class_id'        => $student->edu_class_id,
                    'section_id'          => $student->section_id,
                    'status'              => 'enrolled',
                    'created_at'          => now(),
                    'updated_at'          => now(),
                ]);
            }
        }
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        DB::table('enrollments')->truncate();
        DB::table('academic_sessions')->truncate();
    }
};
