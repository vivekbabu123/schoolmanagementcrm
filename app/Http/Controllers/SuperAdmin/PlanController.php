<?php

declare(strict_types=1);

namespace App\Http\Controllers\SuperAdmin;

use App\Http\Controllers\Controller;
use App\Models\Plan;
use App\Support\Modules;
use Illuminate\Validation\Rule;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

// SuperAdmin manages the subscription plans institutes can be put on.
class PlanController extends Controller
{
    public function index()
    {
        return view('superadmin.plans.index', [
            'plans'    => Plan::withCount('institutes')->orderByRaw('max_students IS NULL')->orderBy('max_students')->get(),
            'disabled' => Modules::disabledGlobally(),
        ]);
    }

    public function store(Request $request)
    {
        $plan = $this->save(new Plan, $request);

        return redirect()->route('superadmin.plans.index')->with('success', "Plan \"{$plan->name}\" created.");
    }

    public function edit(Plan $plan)
    {
        return view('superadmin.plans.edit', ['plan' => $plan]);
    }

    public function update(Request $request, Plan $plan)
    {
        $this->save($plan, $request);

        return redirect()->route('superadmin.plans.index')
            ->with('success', "Plan \"{$plan->name}\" updated. New limits apply to its institutes right away.");
    }

    // Platform-wide module switches: an unticked module is hidden from every
    // institute, whatever its plan.
    public function updateModules(Request $request)
    {
        $request->validate([
            'enabled'   => ['array'],
            'enabled.*' => [Rule::in(Modules::keys())],
        ]);

        $off = array_values(array_diff(Modules::keys(), $request->input('enabled', [])));
        Modules::setDisabledGlobally($off);

        return redirect(route('superadmin.plans.index').'#modules')
            ->with('success', $off
                ? 'Modules updated. Switched off for everyone: '.implode(', ', array_map([Modules::class, 'label'], $off)).'.'
                : 'Modules updated. All modules are on.');
    }

    public function destroy(Plan $plan)
    {
        if ($plan->institutes()->exists()) {
            return back()->withErrors(['plan' => "\"{$plan->name}\" is in use by {$plan->institutes()->count()} institute(s). Move them to another plan first."]);
        }

        if ($plan->is_default) {
            return back()->withErrors(['plan' => 'This is the default plan for new institutes. Make another plan the default first.']);
        }

        $plan->delete();

        return back()->with('success', "Plan \"{$plan->name}\" deleted.");
    }

    // Blank limit / duration fields mean "unlimited" / "never expires".
    private function save(Plan $plan, Request $request): Plan
    {
        $data = $request->validate([
            'name'          => ['required', 'string', 'max:60'],
            'description'   => ['nullable', 'string', 'max:255'],
            'max_students'  => ['nullable', 'integer', 'min:0', 'max:1000000'],
            'max_staff'     => ['nullable', 'integer', 'min:0', 'max:100000'],
            'duration_days' => ['nullable', 'integer', 'min:1', 'max:3650'],
            'price'         => ['nullable', 'numeric', 'min:0', 'max:10000000'],
            'modules'       => ['array'],
            'modules.*'     => [Rule::in(Modules::keys())],
        ]);

        // Every module ticked is stored as null, so modules added in future
        // updates are included automatically.
        $picked          = array_values(array_intersect(Modules::keys(), $request->input('modules', [])));
        $data['modules'] = count($picked) === count(Modules::keys()) ? null : $picked;

        DB::transaction(function () use ($plan, $data, $request) {
            $makeDefault = $request->boolean('is_default');

            if ($makeDefault) {
                Plan::where('id', '!=', $plan->id ?? 0)->update(['is_default' => false]);
            }

            // Keep exactly one default: it can only be moved, not unticked.
            $plan->fill($data + ['is_default' => $makeDefault || ($plan->exists && $plan->is_default)])->save();
        });

        return $plan;
    }
}
