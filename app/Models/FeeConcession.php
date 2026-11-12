<?php

declare(strict_types=1);

namespace App\Models;

use App\Models\Concerns\BelongsToInstitute;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Collection;

class FeeConcession extends Model
{
    use BelongsToInstitute;

    public const REASONS = ['Sibling', 'Staff Ward', 'RTE', 'Merit / Scholarship', 'Financial Hardship', 'Other'];

    protected $fillable = ['institute_id', 'student_id', 'fee_structure_id', 'type', 'value', 'reason', 'created_by'];

    protected $casts = ['value' => 'decimal:2'];

    public function student(): BelongsTo      { return $this->belongsTo(User::class, 'student_id')->withTrashed(); }
    public function feeStructure(): BelongsTo { return $this->belongsTo(FeeStructure::class)->withoutGlobalScopes(); }
    public function createdBy(): BelongsTo    { return $this->belongsTo(User::class, 'created_by')->withTrashed(); }

    // Rupee discount this concession gives on a fee of $gross, never more than the fee.
    public function discountOn(float $gross): float
    {
        $discount = $this->type === 'percent'
            ? round($gross * (float) $this->value / 100, 2)
            : (float) $this->value;

        return min(max($discount, 0), $gross);
    }

    public function label(): string
    {
        return $this->type === 'percent'
            ? rtrim(rtrim(number_format((float) $this->value, 2), '0'), '.') . '%'
            : '₹' . number_format((float) $this->value, 0);
    }

    // student_id => the concession that applies to $structure for each
    // student (structure-specific beats "all fees").
    public static function applicableFor(FeeStructure $structure): Collection
    {
        return static::withoutGlobalScopes()
            ->where('institute_id', $structure->institute_id)
            ->where(fn ($q) => $q->where('fee_structure_id', $structure->id)->orWhereNull('fee_structure_id'))
            ->get()
            ->sortBy(fn ($c) => $c->fee_structure_id === null ? 1 : 0)
            ->unique('student_id')
            ->keyBy('student_id');
    }
}
