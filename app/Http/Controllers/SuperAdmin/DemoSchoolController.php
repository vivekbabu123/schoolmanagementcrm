<?php

declare(strict_types=1);

namespace App\Http\Controllers\SuperAdmin;

use App\Actions\CreateDemoInstituteAction;
use App\Http\Controllers\Controller;

// "Create / reset demo school" on the Institutes page.
class DemoSchoolController extends Controller
{
    public function store(CreateDemoInstituteAction $action)
    {
        // Building ~200 students with months of history takes a while.
        @set_time_limit(300);

        $result = $action->execute();

        $logins = collect($result['logins'])
            ->map(fn ($u, $role) => $role.': '.$u['login'])
            ->implode(' · ');

        return redirect()
            ->route('superadmin.institutes.index')
            ->with('success', 'Demo school is ready. '.$logins.' · Password: '.CreateDemoInstituteAction::PASSWORD);
    }
}
