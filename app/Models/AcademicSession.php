<?php

declare(strict_types=1);

namespace App\Models;

use App\Models\Concerns\BelongsToInstitute;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Carbon;

class AcademicSession extends Model
{
    use BelongsToInstitute;

    protected $fillable = ['institute_id', 'label', 'start_date', 'end_date', 'is_current'];

    protected function casts(): array
    {
        return [
            'start_date' => 'date',
            'end_date'   => 'date',
            'is_current' => 'boolean',
        ];
    }

    public function institute(): BelongsTo
    {
        return $this->belongsTo(Institute::class);
    }

    public function enrollments(): HasMany
    {
        return $this->hasMany(Enrollment::class);
    }

    public static function currentFor(int $instituteId): ?self
    {
        return static::where('institute_id', $instituteId)->where('is_current', true)->first();
    }

    // Every institute needs a "current" session before any scoped record
    // (Attendance, Exam, Enrollment, ...) can be created for it. Uses the
    // same April-to-March cycle as the original historical-data backfill.
    public static function createDefaultFor(int $instituteId): self
    {
        $today     = Carbon::now();
        $startYear = $today->month >= 4 ? $today->year : $today->year - 1;
        $endYear   = $startYear + 1;

        return static::create([
            'institute_id' => $instituteId,
            'label'        => $startYear.'-'.substr((string) $endYear, -2),
            'start_date'   => Carbon::create($startYear, 4, 1),
            'end_date'     => Carbon::create($endYear, 3, 31),
            'is_current'   => true,
        ]);
    }
}
