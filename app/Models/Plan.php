<?php

declare(strict_types=1);

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

// A subscription plan (see the create_plans migration). Limits of null
// mean unlimited; duration_days of null means the plan never expires.
class Plan extends Model
{
    protected $fillable = [
        'name', 'description', 'max_students', 'max_staff', 'duration_days', 'price', 'is_default',
    ];

    protected function casts(): array
    {
        return [
            'max_students'  => 'integer',
            'max_staff'     => 'integer',
            'duration_days' => 'integer',
            'price'         => 'decimal:2',
            'is_default'    => 'boolean',
        ];
    }

    public function institutes(): HasMany
    {
        return $this->hasMany(Institute::class);
    }

    public static function default(): ?self
    {
        return static::where('is_default', true)->first();
    }

    public static function limitLabel(?int $limit): string
    {
        return $limit === null ? 'Unlimited' : (string) $limit;
    }

    public function durationLabel(): string
    {
        return $this->duration_days === null ? 'Never expires' : $this->duration_days.' days';
    }
}
