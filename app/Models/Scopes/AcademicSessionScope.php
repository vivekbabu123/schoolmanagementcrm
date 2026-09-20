<?php

declare(strict_types=1);

namespace App\Models\Scopes;

use App\Models\AcademicSession;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Scope;
use Illuminate\Support\Facades\Auth;

class AcademicSessionScope implements Scope
{
    public function apply(Builder $builder, Model $model): void
    {
        if (! Auth::check()) {
            return;
        }

        $user = Auth::user();

        if ($user->isSuperAdmin() || ! $user->institute_id) {
            return;
        }

        // A report/history page can override which session is being viewed
        // (see routes/admin.php academic-sessions.switch); day-to-day create
        // flows never set this, so they always land in the current session.
        $sessionId = session('viewing_academic_session_id')
            ?? AcademicSession::currentFor($user->institute_id)?->id;

        if ($sessionId) {
            $builder->where($model->getTable().'.academic_session_id', $sessionId);
        }
    }
}
