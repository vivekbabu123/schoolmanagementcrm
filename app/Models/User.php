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
use App\Notifications\VerifyEmailWithOtp;
use App\Support\LoginId;
use Illuminate\Database\Eloquent\Casts\Attribute;
use Illuminate\Auth\MustVerifyEmail as MustVerifyEmailTrait;
use Illuminate\Contracts\Auth\MustVerifyEmail;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Illuminate\Support\Facades\Hash;

class User extends Authenticatable implements MustVerifyEmail
{
    /** @use HasFactory<UserFactory> */
    use HasFactory, Notifiable, MustVerifyEmailTrait, SoftDeletes;

    // A soft-deleted row still holds its email, and the users.email unique
    // index (plus every `unique:users,email` rule) would then block
    // re-adding the same person - e.g. a student who left and re-joins.
    // Prefixing the email on removal frees it while keeping the original
    // readable for anyone looking at historical records.
    protected static function booted(): void
    {
        // Every account gets a Login ID, so people without an email can
        // still sign in. An admin-typed one is kept; otherwise generate.
        static::creating(function (User $user) {
            if (! $user->username) {
                $user->username = LoginId::generate($user->institute_id ? Institute::find($user->institute_id) : null);
            }
        });

        static::softDeleted(function (User $user) {
            if ($user->email) {
                $user->forceFill(['email' => "deleted_{$user->id}_{$user->email}"])->saveQuietly();
            }
        });
    }

    // Stored upper-case so "rps-1001" and "RPS-1001" are the same login.
    protected function username(): Attribute
    {
        return Attribute::make(set: fn (?string $value) => LoginId::normalize($value));
    }

    protected $fillable = [
        'institute_id',
        'edu_class_id',
        'section_id',
        'guardian_id',
        'name',
        'username',
        'email',
        'phone',
        'password',
        'must_change_password',
        'role',
        'status',
        'email_verified_at',
        'designation',
        'subject',
        'admission_no',
        'roll_no',
        'date_of_birth',
        'gender',
        'father_name',
        'mother_name',
        'address',
        'photo',
    ];

    protected $hidden = [
        'password',
        'remember_token',
    ];

    protected function casts(): array
    {
        return [
            'email_verified_at'     => 'datetime',
            'email_otp_expires_at'  => 'datetime',
            'password'              => 'hashed',
            'must_change_password'  => 'boolean',
            'date_of_birth'         => 'date',
            'role'                  => Role::class,
            'status'                => Status::class,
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
        return $this->belongsTo(User::class, 'guardian_id')->withTrashed();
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

    // ── Email Verification (link + OTP) ───────────────────────

    // Overrides MustVerifyEmailTrait's default: also generates a 6-digit
    // code so the verification email offers both a click-through link and
    // a manually-entered code (useful when link-clicking is unreliable).
    public function sendEmailVerificationNotification(): void
    {
        $code = (string) random_int(100000, 999999);

        $this->forceFill([
            'email_otp'            => Hash::make($code),
            'email_otp_expires_at' => now()->addMinutes(10),
        ])->save();

        $this->notify(new VerifyEmailWithOtp($code));
    }

    public function checkEmailOtp(string $code): bool
    {
        if (! $this->email_otp || ! $this->email_otp_expires_at || now()->gt($this->email_otp_expires_at)) {
            return false;
        }

        return Hash::check($code, $this->email_otp);
    }

    public function clearEmailOtp(): void
    {
        $this->forceFill(['email_otp' => null, 'email_otp_expires_at' => null])->save();
    }
}
