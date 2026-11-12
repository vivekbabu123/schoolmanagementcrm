<?php
namespace App\Models;
use App\Models\Concerns\BelongsToInstitute;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class SelfAttendance extends Model
{
    use BelongsToInstitute;

    protected $fillable = [
        'institute_id','user_id','date','check_in_at',
        'selfie_path','status','device_info',
    ];
    protected $casts = ['date'=>'date'];

    public function user(): BelongsTo      { return $this->belongsTo(User::class)->withTrashed(); }
    public function institute(): BelongsTo { return $this->belongsTo(Institute::class); }

    public static function markedToday(int $userId): bool {
        return static::where('user_id',$userId)->where('date',now()->toDateString())->exists();
    }
    public static function todayRecord(int $userId): ?static {
        return static::where('user_id',$userId)->where('date',now()->toDateString())->first();
    }
}