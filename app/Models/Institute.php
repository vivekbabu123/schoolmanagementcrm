<?php

declare(strict_types=1);

namespace App\Models;

use App\Enums\Role;
use App\Enums\Status;
use App\Models\EduClass;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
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
        'plan_id',
        'plan_expires_at',
        'max_devices',
        'student_limit',
        'staff_limit',
        'tagline', 'address', 'city', 'state', 'pincode', 'alt_phone', 'website',
        'board', 'affiliation_no', 'udise_code', 'principal_name', 'established_year',
        'bank_name', 'bank_account_name', 'bank_account_no', 'bank_ifsc', 'bank_branch', 'upi_id', 'gstin',
    ];

    protected function casts(): array
    {
        return [
            'status'          => Status::class,
            'plan_expires_at' => 'date',
            'max_devices'     => 'integer',
            'student_limit'   => 'integer',
            'staff_limit'     => 'integer',
        ];
    }

    // Every new institute starts on the default (Free) plan. Its clock
    // starts when it goes live - see startPlanClock().
    protected static function booted(): void
    {
        static::creating(function (Institute $institute) {
            if (! $institute->plan_id) {
                $institute->plan_id = Plan::default()?->id;
            }
        });
    }

    // ── School profile ───────────────────────────────────────

    // Served by a route (the file is on the private disk), so it works
    // without "php artisan storage:link" on shared hosting.
    public function logoUrl(): ?string
    {
        return $this->logo ? route('institute.logo', ['institute' => $this->id, 'v' => substr(md5($this->logo), 0, 8)]) : null;
    }

    // "12 MG Road, Patna, Bihar - 800001"
    public function fullAddress(): string
    {
        $place = collect([$this->city, $this->state])->filter()->implode(', ');

        return collect([$this->address, $place ?: null])->filter()->implode(', ')
            .($this->pincode ? ' - '.$this->pincode : '');
    }

    public function hasBankDetails(): bool
    {
        return (bool) ($this->bank_account_no || $this->upi_id);
    }

    // ── Plan / subscription ───────────────────────────────────

    public function plan(): BelongsTo
    {
        return $this->belongsTo(Plan::class);
    }

    // Valid through the whole of plan_expires_at; locked from the day after.
    public function planExpired(): bool
    {
        return $this->plan_expires_at !== null && $this->plan_expires_at->endOfDay()->isPast();
    }

    // Days until expiry (0 = last day, negative = expired), null = never.
    public function planDaysLeft(): ?int
    {
        return $this->plan_expires_at === null
            ? null
            : (int) now()->startOfDay()->diffInDays($this->plan_expires_at->copy()->startOfDay(), false);
    }

    // Sets the expiry from the plan's length, if not already set. Called
    // when the institute goes live (approve / activate).
    public function startPlanClock(): void
    {
        if ($this->plan_expires_at === null && $this->plan?->duration_days) {
            $this->plan_expires_at = now()->addDays($this->plan->duration_days)->toDateString();
        }
    }

    // The institute's own cap when the SuperAdmin set one, else the plan's
    // (null = unlimited).
    public function studentLimit(): ?int
    {
        return $this->student_limit ?? $this->plan?->max_students;
    }

    public function staffLimit(): ?int
    {
        return $this->staff_limit ?? $this->plan?->max_staff;
    }

    public function studentCount(): int
    {
        return $this->students()->count();
    }

    // Teachers and employees share one "staff" limit.
    public function staffCount(): int
    {
        return $this->users()->whereIn('role', [Role::Teacher->value, Role::Employee->value])->count();
    }

    // How many more users of this role the plan allows: null = no limit
    // (parents and admins are never counted, nor is an institute without a plan).
    public function remainingSlots(Role|string $role): ?int
    {
        $role = $role instanceof Role ? $role : Role::tryFrom($role);
        [$limit, $used] = match ($role) {
            Role::Student                  => [$this->studentLimit(), fn () => $this->studentCount()],
            Role::Teacher, Role::Employee  => [$this->staffLimit(), fn () => $this->staffCount()],
            default                        => [null, null],
        };

        return $limit === null ? null : max(0, $limit - $used());
    }

    public function planLimitMessage(Role|string $role): string
    {
        $role  = $role instanceof Role ? $role : Role::from($role);
        $plan  = $this->plan?->name ?? 'current';
        $what  = $role === Role::Student
            ? "{$this->studentLimit()} students"
            : "{$this->staffLimit()} staff (teachers + employees)";

        return "Your {$plan} plan allows {$what}, and that limit is reached. Please upgrade your plan to add more.";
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
