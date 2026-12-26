<?php

declare(strict_types=1);

namespace App\Models;

use App\Models\Concerns\BelongsToInstitute;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

// An admission enquiry (lead): who asked, for which class, and where the
// conversation stands.
class Enquiry extends Model
{
    use BelongsToInstitute;

    public const STATUSES = [
        'new'       => ['New', 'indigo', 'bi-stars'],
        'follow_up' => ['Follow up', 'amber', 'bi-telephone-forward'],
        'visited'   => ['Visited school', 'teal', 'bi-building-check'],
        'admitted'  => ['Admitted', 'green', 'bi-patch-check'],
        'lost'      => ['Not interested', 'rose', 'bi-x-circle'],
    ];

    public const SOURCES = [
        'walk_in'   => 'Walk-in',
        'phone'     => 'Phone call',
        'website'   => 'Website form',
        'reference' => 'Reference',
        'social'    => 'Facebook / Instagram',
        'banner'    => 'Banner / pamphlet',
        'other'     => 'Other',
    ];

    protected $fillable = [
        'institute_id', 'student_name', 'parent_name', 'phone', 'email', 'class_wanted',
        'source', 'status', 'next_follow_up', 'notes', 'admitted_user_id', 'created_by',
    ];

    protected $casts = ['next_follow_up' => 'date'];

    public function creator(): BelongsTo  { return $this->belongsTo(User::class, 'created_by')->withTrashed(); }
    public function admitted(): BelongsTo { return $this->belongsTo(User::class, 'admitted_user_id')->withTrashed(); }

    public function statusLabel(): string { return self::STATUSES[$this->status][0] ?? ucfirst($this->status); }
    public function statusTone(): string  { return self::STATUSES[$this->status][1] ?? 'indigo'; }
    public function sourceLabel(): string { return self::SOURCES[$this->source] ?? ucfirst((string) $this->source); }

    public function isOpen(): bool { return ! in_array($this->status, ['admitted', 'lost'], true); }

    public function followUpDue(): bool
    {
        return $this->isOpen() && $this->next_follow_up && $this->next_follow_up->lte(today());
    }

    // Adds a dated line on top of the notes.
    public function addNote(string $note, ?User $by = null): void
    {
        $line = '['.now()->format('d M Y').($by ? ' - '.$by->name : '').'] '.trim($note);
        $this->notes = trim($line."\n".$this->notes);
    }
}
