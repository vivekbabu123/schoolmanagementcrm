<?php
namespace App\Models;

use App\Models\Concerns\BelongsToInstitute;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class ParentTask extends Model
{
    use BelongsToInstitute;

    protected $fillable = [
        'institute_id','created_by','student_id','guardian_id',
        'title','description','due_date','priority','status','completed_at',
    ];

    protected $casts = [
        'due_date'     => 'date',
        'completed_at' => 'datetime',
    ];

    public function institute(): BelongsTo { return $this->belongsTo(Institute::class); }
    public function teacher(): BelongsTo   { return $this->belongsTo(User::class, 'created_by')->withTrashed(); }
    public function student(): BelongsTo   { return $this->belongsTo(User::class, 'student_id')->withTrashed(); }
    public function guardian(): BelongsTo  { return $this->belongsTo(User::class, 'guardian_id')->withTrashed(); }

    public function isOverdue(): bool
    {
        return $this->status === 'pending'
            && $this->due_date !== null
            && $this->due_date->isPast();
    }

    public function statusBadgeClass(): string
    {
        return match(true) {
            $this->status === 'completed' => 'badge-leave-approved',
            $this->isOverdue()            => 'badge-leave-rejected',
            default                       => 'badge-leave-pending',
        };
    }

    public function priorityBadgeClass(): string
    {
        return match($this->priority) {
            'high'   => 'leave-type-emergency',
            'low'    => 'leave-type-casual',
            default  => 'leave-type-sick',
        };
    }
}
