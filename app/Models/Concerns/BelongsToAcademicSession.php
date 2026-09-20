<?php

declare(strict_types=1);

namespace App\Models\Concerns;

use App\Models\AcademicSession;
use App\Models\Scopes\AcademicSessionScope;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Auth;

trait BelongsToAcademicSession
{
    public static function bootBelongsToAcademicSession(): void
    {
        static::addGlobalScope(new AcademicSessionScope);

        static::creating(function (Model $model) {
            if ($model->academic_session_id) {
                return;
            }

            if (Auth::check() && ! Auth::user()->isSuperAdmin() && Auth::user()->institute_id) {
                $model->academic_session_id = AcademicSession::currentFor(Auth::user()->institute_id)?->id;
            }
        });
    }
}
