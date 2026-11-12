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
        'receipt_prefix',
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

    // Receipt prefix: the admin-set value, else the name's initials
    // ("Raj Public School" -> "RPS"), else "RCP".
    public function receiptPrefix(): string
    {
        $prefix = $this->receipt_prefix;

        if (! $prefix) {
            // Drop apostrophes first so "Xavier's" stays one word.
            $name  = str_replace(["'", '’'], '', (string) $this->name);
            $words = preg_split('/[^A-Za-z0-9]+/', $name, -1, PREG_SPLIT_NO_EMPTY);
            $prefix = implode('', array_map(fn ($w) => $w[0], $words));
        }

        $prefix = strtoupper(substr(preg_replace('/[^A-Za-z0-9]/', '', $prefix), 0, 6));

        return $prefix !== '' ? $prefix : 'RCP';
    }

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
