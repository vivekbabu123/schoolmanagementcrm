<?php

declare(strict_types=1);

namespace App\Policies;

use App\Models\StudyMaterial;
use App\Models\User;

class StudyMaterialPolicy
{
    // Teacher removing material they uploaded
    public function delete(User $user, StudyMaterial $material): bool
    {
        return $user->id === $material->uploaded_by;
    }
}
