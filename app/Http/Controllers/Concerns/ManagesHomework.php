<?php

declare(strict_types=1);

namespace App\Http\Controllers\Concerns;

use App\Http\Requests\Admin\StoreUserRequest;
use App\Models\EduClass;
use App\Models\Homework;
use App\Models\Section;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\Rule;

// Giving, editing and removing homework - shared by teachers and the admin.
trait ManagesHomework
{
    /** Classes of the institute with their sections, for the class picker. */
    protected function homeworkClasses(User $user): Collection
    {
        return EduClass::where('institute_id', $user->institute_id)
            ->with(['sections' => fn ($q) => $q->orderBy('name')])
            ->orderBy('order')->orderBy('name')->get();
    }

    protected function homeworkSubjects(): array
    {
        return StoreUserRequest::SUBJECTS;
    }

    protected function validateHomework(Request $request, User $user): array
    {
        $data = $request->validate([
            'edu_class_id' => ['required', 'integer', Rule::exists('edu_classes', 'id')->where('institute_id', $user->institute_id)],
            'section_id'   => ['nullable', 'integer', Rule::exists('sections', 'id')->where('edu_class_id', $request->input('edu_class_id'))],
            'subject'      => ['required', 'string', 'max:100'],
            'title'        => ['required', 'string', 'max:200'],
            'description'  => ['nullable', 'string', 'max:3000'],
            'assigned_on'  => ['required', 'date', 'after_or_equal:'.today()->subDays(30)->toDateString(), 'before_or_equal:'.today()->addDays(30)->toDateString()],
            'due_date'     => ['nullable', 'date', 'after_or_equal:assigned_on'],
            'attachment'   => ['nullable', 'file', 'mimes:jpg,jpeg,png,webp,pdf', 'max:5120'],
            'remove_attachment' => ['nullable', 'boolean'],
        ], [
            'title.required'          => 'Write the homework.',
            'section_id.exists'       => 'That section is not in the chosen class.',
            'due_date.after_or_equal' => 'The submit date cannot be before the homework date.',
            'attachment.mimes'        => 'Attach a photo (JPG, PNG) or a PDF.',
            'attachment.max'          => 'The attachment must be under 5 MB.',
        ], [
            'edu_class_id' => 'class',
            'assigned_on'  => 'homework date',
            'due_date'     => 'submit by',
        ]);

        unset($data['attachment'], $data['remove_attachment']);

        return $data;
    }

    protected function storeHomework(Request $request, User $user): Homework
    {
        $data = $this->validateHomework($request, $user);

        $homework = new Homework($data + [
            'institute_id' => $user->institute_id,
            'created_by'   => $user->id,
        ]);
        $this->takeAttachment($request, $homework);
        $homework->save();

        return $homework;
    }

    protected function updateHomework(Request $request, User $user, Homework $homework): void
    {
        abort_unless($homework->editableBy($user), 403);

        $homework->fill($this->validateHomework($request, $user));

        $old = $homework->attachment_path;
        if ($request->hasFile('attachment')) {
            $this->takeAttachment($request, $homework);
        } elseif ($request->boolean('remove_attachment')) {
            $homework->attachment_path = null;
            $homework->attachment_name = null;
        }
        $homework->save();

        if ($old && $old !== $homework->attachment_path) {
            Storage::disk('private')->delete($old);
        }
    }

    protected function destroyHomework(User $user, Homework $homework): void
    {
        abort_unless($homework->editableBy($user), 403);

        if ($homework->attachment_path) {
            Storage::disk('private')->delete($homework->attachment_path);
        }
        $homework->delete();
    }

    private function takeAttachment(Request $request, Homework $homework): void
    {
        if (! $request->hasFile('attachment')) {
            return;
        }

        $file = $request->file('attachment');
        $homework->attachment_path = $file->store('homework/'.$homework->institute_id, 'private');
        $homework->attachment_name = mb_substr($file->getClientOriginalName(), 0, 255);
    }
}
