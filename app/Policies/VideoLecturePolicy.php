<?php

declare(strict_types=1);

namespace App\Policies;

use App\Models\User;
use App\Models\VideoLecture;

class VideoLecturePolicy
{
    // Teacher managing a video lecture they uploaded
    public function update(User $user, VideoLecture $video): bool
    {
        return $user->id === $video->uploaded_by;
    }

    public function delete(User $user, VideoLecture $video): bool
    {
        return $user->id === $video->uploaded_by;
    }
}
