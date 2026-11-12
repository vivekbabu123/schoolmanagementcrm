<?php
namespace App\Models;
use App\Models\Concerns\BelongsToInstitute;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Carbon\Carbon;

class LeaveApplication extends Model
{
    use BelongsToInstitute;

    protected $fillable = [
        'institute_id','user_id','leave_type','from_date','to_date',
        'total_days','reason','status','reviewed_by','reviewed_at','reviewer_remarks',
    ];
    protected $casts = ['from_date'=>'date','to_date'=>'date','reviewed_at'=>'datetime'];

    public function applicant(): BelongsTo { return $this->belongsTo(User::class,'user_id')->withTrashed(); }
    public function reviewer(): BelongsTo  { return $this->belongsTo(User::class,'reviewed_by')->withTrashed(); }
    public function institute(): BelongsTo { return $this->belongsTo(Institute::class); }

    public function statusBadgeClass(): string {
        return match($this->status) {
            'approved' => 'badge-leave-approved',
            'rejected' => 'badge-leave-rejected',
            default    => 'badge-leave-pending',
        };
    }
    public function typeIcon(): string {
        return match($this->leave_type) {
            'sick'      => 'bi-thermometer-half',
            'emergency' => 'bi-exclamation-triangle-fill',
            'maternity' => 'bi-heart-fill',
            default     => 'bi-calendar-minus',
        };
    }
    public function typeBadgeClass(): string {
        return match($this->leave_type) {
            'sick'      => 'leave-type-sick',
            'emergency' => 'leave-type-emergency',
            'maternity' => 'leave-type-maternity',
            default     => 'leave-type-casual',
        };
    }
    public static function calcDays(string $from, string $to): int {
        return max(1, Carbon::parse($from)->diffInDays(Carbon::parse($to)) + 1);
    }
}