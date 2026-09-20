<?php

declare(strict_types=1);

namespace App\Policies;

use App\Models\User;
use App\Models\UserDocument;

class UserDocumentPolicy
{
    public function view(User $user, UserDocument $document): bool
    {
        return $user->id === $document->user_id;
    }

    public function delete(User $user, UserDocument $document): bool
    {
        return $user->id === $document->user_id;
    }
}
