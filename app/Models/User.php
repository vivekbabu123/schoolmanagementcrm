<?php

declare(strict_types=1);

namespace App\Models;

use App\Enums\Role;
use App\Enums\Status;
use Database\Factories\UserFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use App\Models\AcademicSession;
use App\Models\EduClass;
use App\Models\Enrollment;
use App\Models\Section;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;

class User extends Authenticatable
{
    /** @use HasFactory<UserFactory> */
    use HasFactory, Notifiable;

    protected $fillable = [
        'institute_id',
        'edu_class_id',
        'section_id',
        'guardian_id',
        'name',
        'email',
        'password',
        'role',
        'status',
    ];

    protected $hidden = [
        'password',
        'remember_token',
    ];

    protected function casts(): array
    {
        return [
            'email_verified_at' => 'datetime',
            'password'          => 'hashed',
            'role'              => Role::class,
            'status'            => Status::class,
        ];
    }

    // ── Relationships ─────────────────────────────────────────

    public function institute(): BelongsTo
    {
        return $this->belongsTo(Institute::class);
    }

    public function documents(): HasMany
    {
        return $this->hasMany(UserDocument::class);
    }

    public function selfAttendances(): HasMany
    {
        return $this->hasMany(SelfAttendance::class);
    }

    public function eduClass(): BelongsTo
    {
        return $this->belongsTo(EduClass::class, 'edu_class_id');
    }

    public function section(): BelongsTo
    {
        return $this->belongsTo(Section::class, 'section_id');
    }

    public function guardian(): BelongsTo
    {
        return $this->belongsTo(User::class, 'guardian_id');
    }

    public function children(): HasMany
    {
        return $this->hasMany(User::class, 'guardian_id');
    }

    public function enrollments(): HasMany
    {
        return $this->hasMany(Enrollment::class, 'student_id');
    }

    // This student's enrollment row for the institute's current academic
    // session — the historical source of truth, vs edu_class_id/section_id
    // above which are just a fast "current class" cache kept in sync with it.
    public function currentEnrollment(): ?Enrollment
    {
        if (! $this->institute_id) {
            return null;
        }

        $currentSessionId = AcademicSession::currentFor($this->institute_id)?->id;

        if (! $currentSessionId) {
            return null;
        }

        return $this->enrollments()->where('academic_session_id', $currentSessionId)->first();
    }

    // ── Role Helpers ──────────────────────────────────────────

    public function isSuperAdmin(): bool
    {
        return $this->role === Role::SuperAdmin;
    }

    public function isAdmin(): bool
    {
        return $this->role === Role::Admin;
    }

    public function isTeacher(): bool
    {
        return $this->role === Role::Teacher;
    }

    public function isStudent(): bool
    {
        return $this->role === Role::Student;
    }

    public function isEmployee(): bool
    {
        return $this->role === Role::Employee;
    }

    public function isGuardian(): bool
    {
        return $this->role === Role::Guardian;
    }

    // ── Status Helpers ────────────────────────────────────────

    public function isActive(): bool
    {
        return $this->status === Status::Active;
    }

    // ── Delegated to Enum ─────────────────────────────────────

    public function dashboardRoute(): string
    {
        return $this->role->dashboardRoute();
    }

    public function roleLabel(): string
    {
        return $this->role->label();
    }
}
