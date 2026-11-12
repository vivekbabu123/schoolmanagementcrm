<?php

declare(strict_types=1);

namespace App\Http\Controllers\Admin;

use App\Actions\ApplyConcessionToBillsAction;
use App\Enums\Role;
use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\StoreFeeConcessionRequest;
use App\Models\FeeConcession;
use App\Models\FeeStructure;
use App\Models\User;
use Illuminate\Support\Facades\Auth;

class FeeConcessionController extends Controller
{
    private function institute() { return Auth::user()->institute; }

    public function index()
    {
        $institute = $this->institute();

        return view('admin.fees.concessions', [
            'institute'   => $institute,
            'concessions' => FeeConcession::with(['student.eduClass', 'feeStructure', 'createdBy'])->latest()->get(),
            'students'    => User::where('institute_id', $institute->id)->where('role', Role::Student->value)
                                 ->with('eduClass')->orderBy('name')->get(),
            'structures'  => FeeStructure::where('institute_id', $institute->id)->orderBy('name')->get(),
        ]);
    }

    public function store(StoreFeeConcessionRequest $request, ApplyConcessionToBillsAction $apply)
    {
        $data = $request->validated();

        $concession = FeeConcession::create([
            'institute_id'     => $this->institute()->id,
            'student_id'       => $data['student_id'],
            // Absent from validated() when "All fees" is chosen.
            'fee_structure_id' => ($data['fee_structure_id'] ?? null) ?: null,
            'type'             => $data['type'],
            'value'            => $data['value'],
            'reason'           => $data['reason'] . (filled($data['note'] ?? null) ? ': ' . $data['note'] : ''),
            'created_by'       => Auth::id(),
        ]);

        $msg = "Concession of {$concession->label()} added for {$concession->student->name}. It applies to newly generated bills.";

        if ($request->boolean('apply_existing')) {
            $count = $apply->execute($concession);
            $msg .= " {$count} existing unpaid bill(s) were re-priced.";
        }

        return redirect()->route('admin.fees.concessions.index')->with('success', $msg);
    }

    public function destroy(FeeConcession $concession)
    {
        // InstituteScope on route binding already 404s other institutes'
        // rows; this is a belt-and-braces check.
        abort_if($concession->institute_id !== $this->institute()->id, 403);

        $concession->delete();

        return back()->with('success', 'Concession removed. Bills already generated keep their discount; new bills will be at the full fee.');
    }
}
