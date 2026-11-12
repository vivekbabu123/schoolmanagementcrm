<?php
namespace App\Models;

use App\Models\Concerns\BelongsToInstitute;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Notice extends Model
{
    use BelongsToInstitute;

    protected $fillable = [
        'institute_id','created_by','title','content',
        'type','target_roles','is_pinned','is_published','expires_at',
    ];

    protected $casts = [
        'target_roles' => 'array',
        'is_pinned'    => 'boolean',
        'is_published' => 'boolean',
        'expires_at'   => 'date',
    ];

    public function creator(): BelongsTo   { return $this->belongsTo(User::class,'created_by')->withTrashed(); }
    public function institute(): BelongsTo { return $this->belongsTo(Institute::class); }

    public function isExpired(): bool
    {
        return $this->expires_at !== null && $this->expires_at->isPast();
    }

    public function isVisibleTo(string $role): bool
    {
        if (empty($this->target_roles)) return true;
        return in_array($role, $this->target_roles);
    }

    public function typeBadgeClass(): string
    {
        return match($this->type) {
            'urgent'   => 'notice-badge-urgent',
            'academic' => 'notice-badge-academic',
            'finance'  => 'notice-badge-finance',
            default    => 'notice-badge-general',
        };
    }

    public function typeIcon(): string
    {
        return match($this->type) {
            'urgent'   => 'bi-exclamation-triangle-fill',
            'academic' => 'bi-book-fill',
            'finance'  => 'bi-cash-coin',
            default    => 'bi-megaphone-fill',
        };
    }
}