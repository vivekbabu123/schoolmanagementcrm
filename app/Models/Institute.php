<?php

declare(strict_types=1);

namespace App\Models;

use App\Enums\Role;
use App\Enums\Status;
use App\Models\EduClass;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Institute extends Model
{
    use HasFactory;

    protected $fillable = [
        'name',
        'type',
        'slug',
        'email',
        'phone',
        'logo',
        'status',
    ];

    protected function casts(): array
    {
        return [
            'status' => Status::class,
        ];
    }

    // ── Relationships ─────────────────────────────────────────

    public function users(): HasMany
    {
        return $this->hasMany(User::class);
    }

    public function admins(): HasMany
    {
        return $this->hasMany(User::class)->where('role', Role::Admin->value);
    }

    public function teachers(): HasMany
    {
        return $this->hasMany(User::class)->where('role', Role::Teacher->value);
    }

    public function students(): HasMany
    {
        return $this->hasMany(User::class)->where('role', Role::Student->value);
    }

    public function employees(): HasMany
    {
        return $this->hasMany(User::class)->where('role', Role::Employee->value);
    }

    public function guardians(): HasMany
    {
        return $this->hasMany(User::class)->where('role', Role::Guardian->value);
    }

    public function classes(): HasMany
    {
        return $this->hasMany(EduClass::class)->orderBy('order')->orderBy('name');
    }

    // ── Helpers ───────────────────────────────────────────────

    public function isActive(): bool
    {
        return $this->status === Status::Active;
    }

    public function typeLabel(): string
    {
        return match($this->type ?? 'school') {
            'school'     => 'School',
            'college'    => 'College',
            'coaching'   => 'Coaching Center',
            'university' => 'University',
            default      => 'Institute',
        };
    }

    public function typeIcon(): string
    {
        return match($this->type ?? 'school') {
            'school'     => 'bi-building',
            'college'    => 'bi-bank',
            'coaching'   => 'bi-mortarboard-fill',
            'university' => 'bi-book-half',
            default      => 'bi-building',
        };
    }

    public function typeBadgeClass(): string
    {
        return match($this->type ?? 'school') {
            'school'     => 'badge-type-school',
            'college'    => 'badge-type-college',
            'coaching'   => 'badge-type-coaching',
            'university' => 'badge-type-university',
            default      => 'badge-type-school',
        };
    }
}
