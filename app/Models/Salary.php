<?php
namespace App\Models;

use App\Models\Concerns\BelongsToInstitute;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Salary extends Model
{
    use BelongsToInstitute;

    protected $fillable = [
        'institute_id','user_id','month','year',
        'basic_salary','allowances','deductions','net_salary',
        'status','paid_date','payment_method','receipt_number',
        'remarks','generated_by',
    ];

    protected $casts = ['paid_date' => 'date'];

    public function user(): BelongsTo       { return $this->belongsTo(User::class)->withTrashed(); }
    public function institute(): BelongsTo  { return $this->belongsTo(Institute::class); }
    public function generatedBy(): BelongsTo { return $this->belongsTo(User::class,'generated_by')->withTrashed(); }

    public function monthLabel(): string
    {
        return \Carbon\Carbon::createFromDate($this->year, $this->month, 1)->format('F Y');
    }

    public function statusBadgeClass(): string
    {
        return $this->status === 'paid' ? 'badge-salary-paid' : 'badge-salary-pending';
    }

    public static function generateReceipt(): string
    {
        return 'SAL-' . strtoupper(substr(md5(uniqid()), 0, 8));
    }

    public function computeNet(): float
    {
        return (float)$this->basic_salary + (float)$this->allowances - (float)$this->deductions;
    }
}