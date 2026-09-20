<?php

declare(strict_types=1);

namespace App\Models\Concerns;

use App\Models\Scopes\InstituteScope;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Auth;

trait BelongsToInstitute
{
    public static function bootBelongsToInstitute(): void
    {
        static::addGlobalScope(new InstituteScope);

        static::creating(function (Model $model) {
            if ($model->institute_id) {
                return;
            }

            if (Auth::check() && ! Auth::user()->isSuperAdmin()) {
                $model->institute_id = Auth::user()->institute_id;
            }
        });
    }
}
