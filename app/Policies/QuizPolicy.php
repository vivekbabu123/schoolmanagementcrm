<?php

declare(strict_types=1);

namespace App\Policies;

use App\Models\Quiz;
use App\Models\User;

class QuizPolicy
{
    public function view(User $user, Quiz $quiz): bool
    {
        return $user->id === $quiz->created_by;
    }

    public function update(User $user, Quiz $quiz): bool
    {
        return $user->id === $quiz->created_by;
    }

    public function delete(User $user, Quiz $quiz): bool
    {
        return $user->id === $quiz->created_by;
    }
}
