<?php

declare(strict_types=1);

namespace App\Policies;

use App\Models\QuizAttempt;
use App\Models\User;

class QuizAttemptPolicy
{
    // Student viewing their own quiz result
    public function view(User $user, QuizAttempt $attempt): bool
    {
        return $user->id === $attempt->student_id;
    }
}
