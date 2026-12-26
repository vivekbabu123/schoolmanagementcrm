<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use App\Models\Homework;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Storage;

// The photo or PDF attached to a homework, for the school's staff, the
// students it was given to and their parents only.
class HomeworkAttachmentController extends Controller
{
    public function show(Homework $homework)
    {
        abort_unless($homework->attachment_path && $homework->visibleTo(Auth::user()), 404);
        abort_unless(Storage::disk('private')->exists($homework->attachment_path), 404);

        return Storage::disk('private')->response($homework->attachment_path, $homework->attachment_name, [
            'X-Content-Type-Options' => 'nosniff',
            'Cache-Control'          => 'private, max-age=3600',
        ]);
    }
}
