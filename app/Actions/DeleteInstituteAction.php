<?php

declare(strict_types=1);

namespace App\Actions;

use App\Models\AcademicSession;
use App\Models\EduClass;
use App\Models\Institute;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;

// Permanently removes an institute with all of its people, records and
// uploaded files. users.institute_id is ON DELETE SET NULL, so deleting the
// institute alone used to leave every account behind as an orphan: still
// holding students' personal data, and still blocking those emails from
// registering anywhere else.
class DeleteInstituteAction
{
    public function execute(Institute $institute): void
    {
        $id = $institute->id;

        // Captured up front: once the institute row is gone, users.institute_id
        // is already NULL and these can no longer be found. withTrashed-style
        // raw query so soft-deleted (removed) accounts are included too.
        $userIds = DB::table('users')->where('institute_id', $id)->pluck('id');

        $files = collect()
            ->merge(DB::table('user_documents')->where('institute_id', $id)->pluck('file_path'))
            ->merge(DB::table('self_attendances')->where('institute_id', $id)->pluck('selfie_path'))
            ->merge(DB::table('study_materials')->where('institute_id', $id)->pluck('file_path'))
            ->merge(DB::table('homeworks')->where('institute_id', $id)->pluck('attachment_path'))
            ->merge(DB::table('fee_payment_requests')->where('institute_id', $id)->pluck('screenshot_path'))
            ->merge(DB::table('expenses')->where('institute_id', $id)->pluck('bill_path'))
            ->merge(DB::table('users')->where('institute_id', $id)->pluck('photo'))
            ->push($institute->logo)
            ->filter()
            ->unique()
            ->values();

        DB::transaction(function () use ($institute, $id, $userIds) {
            // Several tables are reachable through two FK paths with different
            // ON DELETE actions, and MySQL rejects such a "diamond" in one
            // DELETE. So we peel layers off leaf-first:
            //  1. sections - attendances/enrollments/timetables CASCADE from
            //     edu_classes but SET NULL from sections; deleting a class
            //     (which cascades its sections) hit both at once.
            //  2. classes and sessions - fee_structures etc. CASCADE from
            //     institute_id but SET NULL from these.
            //  3. the institute itself, now only single-path cascades.
            // UPI requests hang off both bills (cascade) and payments
            // (set null) - remove them first so no delete meets both.
            DB::table('fee_payment_requests')->where('institute_id', $id)->delete();
            DB::table('sections')
                ->whereIn('edu_class_id', DB::table('edu_classes')->where('institute_id', $id)->select('id'))
                ->delete();
            EduClass::where('institute_id', $id)->delete();
            AcademicSession::where('institute_id', $id)->delete();
            $institute->delete();

            // Institute-owned rows are gone by now, so this only cascades the
            // little that hangs off users directly. Raw query = real DELETE,
            // bypassing User's SoftDeletes.
            DB::table('users')->whereIn('id', $userIds)->delete();
        });

        // Files last, and only after the commit: a rolled-back delete must
        // not have already destroyed the uploads.
        if ($files->isNotEmpty()) {
            Storage::disk('private')->delete($files->all());
        }
    }
}
