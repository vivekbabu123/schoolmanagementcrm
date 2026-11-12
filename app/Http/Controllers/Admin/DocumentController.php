<?php
namespace App\Http\Controllers\Admin;
use App\Enums\Role;
use App\Http\Controllers\Controller;
use App\Http\Controllers\Concerns\ServesPrivateFile;
use App\Models\User;
use App\Models\UserDocument;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Storage;

class DocumentController extends Controller
{
    use ServesPrivateFile;

    private function institute() { return Auth::user()->institute; }

    public function index(Request $request)
    {
        $institute = $this->institute();
        $role      = $request->get('role', Role::Teacher->value);

        $users = User::where('institute_id',$institute->id)
            ->where('role',$role)
            ->withCount('documents')
            ->orderBy('name')->get();

        $selected = $request->get('user_id');
        $docs = $selected
            ? UserDocument::where('user_id',$selected)->where('institute_id',$institute->id)->latest()->get()
            : collect();

        return view('admin.documents.index', compact('users','docs','role','selected','institute'));
    }

    public function verify(UserDocument $document)
    {
        abort_if($document->institute_id !== $this->institute()->id, 403);
        $document->update([
            'is_verified' => !$document->is_verified,
            'verified_by' => $document->is_verified ? null : Auth::id(),
            'verified_at' => $document->is_verified ? null : now(),
        ]);
        // is_verified already holds the NEW value here.
        return back()->with('success', $document->is_verified ? 'Document verified.' : 'Document unverified.');
    }

    public function view(UserDocument $document)
    {
        abort_if($document->institute_id !== $this->institute()->id, 403);
        return $this->servePrivateFile($document->file_path, $document->file_name);
    }
}
